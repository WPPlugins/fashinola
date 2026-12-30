( function ( $, config ) {
	'use strict';

	if ( ! config ) {
		return;
	}

	var state = {
		productId: config.productId || 0,
		modelAttachmentId: 0,
		garmentAttachmentId: 0,
		modelPreviewUrl: '',
		garmentPreviewUrl: '',
		resultFullUrl: '',
		generationId: 0,
		pollTimer: null,
		polling: false,
		billingBlocked: false,
		billingReady: ! config.configured,
		generating: false,
		settings: Object.assign( {}, config.defaults || {} ),
	};

	var $modal = $( '#fashinola-tryon-modal' );
	var $categoryInfoModal = $( '#fashinola-category-info-modal' );
	var $resultLightbox = $( '#fashinola-result-lightbox' );
	var categoryInfoTrigger = null;
	var resultLightboxTrigger = null;

	function restRequest( method, path, body ) {
		return $.ajax( {
			url: config.restUrl.replace( /\/$/, '' ) + path,
			method: method,
			contentType: 'application/json',
			dataType: 'json',
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', config.nonce );
			},
			data: body ? JSON.stringify( body ) : undefined,
		} );
	}

	var creditsSalesErrorCodes = {
		fashinola_insufficient_credits: true,
	};

	function escapeHtml( value ) {
		return $( '<div>' ).text( value || '' ).html();
	}

	function showNotice( selector, message, options ) {
		var $notice = $modal.find( selector );
		var useHtml = options && options.html;

		if ( ! message ) {
			$notice.attr( 'hidden', true ).empty();
			return;
		}

		$notice.removeAttr( 'hidden' );

		if ( useHtml ) {
			$notice.html( message );
		} else {
			$notice.text( message );
		}
	}

	function showCreditsSalesNotice( selector, message ) {
		var text = message || config.i18n.insufficientCredits;

		if ( ! config.pricingUrl || ! config.i18n.buyCredits ) {
			showNotice( selector, text );
			return;
		}

		var html =
			'<span>' + escapeHtml( text ) + '</span> ' +
			'<a href="' + escapeHtml( config.pricingUrl ) + '" target="_blank" rel="noopener noreferrer">' +
			escapeHtml( config.i18n.buyCredits ) +
			'</a>';

		showNotice( selector, html, { html: true } );
	}

	function isModelPreviewSelector( selector ) {
		return selector.indexOf( 'model' ) !== -1;
	}

	function isGarmentPreviewSelector( selector ) {
		return selector.indexOf( 'garment' ) !== -1;
	}

	function previewKind( selector ) {
		if ( isModelPreviewSelector( selector ) ) {
			return 'model';
		}

		if ( isGarmentPreviewSelector( selector ) ) {
			return 'garment';
		}

		return 'result';
	}

	function emptyPreviewMarkup( kind ) {
		var title = 'model' === kind ? config.i18n.modelEmptyTitle : config.i18n.garmentEmptyTitle;
		var text = 'model' === kind ? config.i18n.modelEmptyText : config.i18n.garmentEmptyText;
		var icon = 'model' === kind ? 'dashicons-admin-users' : 'dashicons-format-image';

		return (
			'<div class="fashinola-preview__empty">' +
			'<span class="dashicons ' + icon + '" aria-hidden="true"></span>' +
			'<strong>' + escapeHtml( title ) + '</strong>' +
			'<span>' + escapeHtml( text ) + '</span>' +
			'</div>'
		);
	}

	function canGenerate() {
		var productId = state.productId || config.productId;

		return !! config.configured &&
			productId > 0 &&
			state.billingReady &&
			! state.billingBlocked &&
			! state.generating &&
			state.modelAttachmentId > 0 &&
			state.garmentAttachmentId > 0;
	}

	function readinessMessage() {
		var productId = state.productId || config.productId;

		if ( ! config.configured ) {
			return config.i18n.notConfigured;
		}

		if ( ! productId ) {
			return config.i18n.saveProductFirst;
		}

		if ( state.billingBlocked ) {
			return config.i18n.insufficientCredits;
		}

		if ( ! state.billingReady && state.modelAttachmentId && state.garmentAttachmentId ) {
			return config.i18n.checkingCredits;
		}

		if ( ! state.modelAttachmentId ) {
			return config.i18n.selectModel;
		}

		if ( ! state.garmentAttachmentId ) {
			return config.i18n.selectGarment;
		}

		return config.i18n.readyToGenerate;
	}

	function updateFlow() {
		var hasImages = state.modelAttachmentId > 0 && state.garmentAttachmentId > 0;
		var active = 'images';

		if ( state.generating ) {
			active = 'generate';
		} else if ( hasImages ) {
			active = 'options';
		}

		$modal.find( '.fashinola-flow__item' ).each( function () {
			var $item = $( this );
			var key = $item.attr( 'data-fashinola-flow' );
			var done = ( 'images' === key && hasImages ) || ( 'options' === key && state.generating );

			$item.toggleClass( 'is-active', key === active );
			$item.toggleClass( 'is-done', done && key !== active );

			if ( key === active ) {
				$item.attr( 'aria-current', 'step' );
			} else {
				$item.removeAttr( 'aria-current' );
			}
		} );
	}

	function updateComposerState() {
		var hasAny = state.modelAttachmentId > 0 || state.garmentAttachmentId > 0;
		var $button = $modal.find( '[data-fashinola-generate]' );

		$modal.find( '[data-fashinola-swap-images]' ).prop( 'disabled', ! hasAny );
		$modal.find( '[data-fashinola-readiness]' ).text( readinessMessage() );

		if ( ! state.generating ) {
			$button.prop( 'disabled', ! canGenerate() );
		}

		updateFlow();
	}

	function setGenerating( active ) {
		var $button = $modal.find( '[data-fashinola-generate]' );

		state.generating = !! active;
		$modal.toggleClass( 'is-generating', state.generating );

		if ( state.generating ) {
			if ( ! $button.data( 'idleLabel' ) ) {
				$button.data( 'idleLabel', $button.text() );
			}

			$button.text( config.i18n.generating || config.i18n.processing );
			$button.prop( 'disabled', true );
		} else if ( $button.data( 'idleLabel' ) ) {
			$button.text( $button.data( 'idleLabel' ) );
		}

		updateComposerState();
	}

	function setPreview( selector, attachmentId, url, fullUrl ) {
		var $preview = $modal.find( selector );
		var kind = previewKind( selector );

		$preview.removeClass( 'is-loading has-image' );

		if ( ! attachmentId || ! url ) {
			if ( 'model' === kind ) {
				state.modelAttachmentId = 0;
				state.modelPreviewUrl = '';
			} else if ( 'garment' === kind ) {
				state.garmentAttachmentId = 0;
				state.garmentPreviewUrl = '';
			} else if ( 'result' === kind ) {
				state.resultFullUrl = '';
				closeResultLightbox();
			}

			$preview.html( 'result' === kind ? '' : emptyPreviewMarkup( kind ) );
			updateComposerState();
			return;
		}

		if ( 'model' === kind ) {
			state.modelAttachmentId = attachmentId;
			state.modelPreviewUrl = url;
		} else if ( 'garment' === kind ) {
			state.garmentAttachmentId = attachmentId;
			state.garmentPreviewUrl = url;
		} else if ( 'result' === kind ) {
			state.resultFullUrl = fullUrl || url;
		}

		var html;

		if ( 'result' === kind ) {
			html =
				'<button type="button" class="fashinola-preview__zoom" data-fashinola-open-result aria-label="' + escapeHtml( config.i18n.viewOriginalSize ) + '">' +
				'<img src="' + escapeHtml( url ) + '" alt="" />' +
				'<span class="fashinola-preview__zoom-label" aria-hidden="true">' +
				'<span class="dashicons dashicons-search"></span>' +
				escapeHtml( config.i18n.originalSize ) +
				'</span></button>';
			$preview.addClass( 'has-image' );
		} else {
			html = '<img src="' + escapeHtml( url ) + '" alt="" />';
		}

		if ( 'model' === kind || 'garment' === kind ) {
			var clearLabel = 'model' === kind ? config.i18n.removeModel : config.i18n.removeGarment;

			html +=
				'<button type="button" class="fashinola-preview__clear" data-fashinola-clear="' + kind + '" aria-label="' + escapeHtml( clearLabel ) + '">' +
				'<span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' +
				'<span class="fashinola-preview__badge">' + escapeHtml( config.i18n.selected ) + '</span>';
			$preview.addClass( 'has-image' );
		}

		$preview.html( html );
		updateComposerState();
	}

	function swapImages() {
		var modelId = state.modelAttachmentId;
		var garmentId = state.garmentAttachmentId;
		var modelUrl = state.modelPreviewUrl;
		var garmentUrl = state.garmentPreviewUrl;

		if ( ! modelId && ! garmentId ) {
			return;
		}

		setPreview( '[data-fashinola-model-preview]', garmentId, garmentUrl );
		setPreview( '[data-fashinola-garment-preview]', modelId, modelUrl );
	}

	function setStep( step ) {
		$modal.find( '[data-fashinola-step="form"]' ).toggle( step === 'form' );
		$modal.find( '[data-fashinola-step="result"]' ).toggle( step === 'result' );
	}

	function formatBillingLine( template, value ) {
		return String( template ).replace( /%(\d*\$)?d/, String( value ) );
	}

	function renderBillingQuote( quote ) {
		var $billing = $modal.find( '[data-fashinola-billing]' );

		state.billingReady = true;

		if ( ! quote || null === quote.spendable_credits || typeof quote.spendable_credits === 'undefined' ) {
			state.billingBlocked = false;
			$billing.attr( 'hidden', true ).text( '' );
			updateComposerState();
			return;
		}

		var parts = [];

		if ( null !== quote.remaining_credits && typeof quote.remaining_credits !== 'undefined' ) {
			parts.push( formatBillingLine( config.i18n.creditsRemaining, quote.remaining_credits ) );
		}

		parts.push( formatBillingLine( config.i18n.creditsSpendable, quote.spendable_credits ) );

		if ( quote.generation_cost > 0 ) {
			parts.push( formatBillingLine( config.i18n.creditsPerGeneration, quote.generation_cost ) );
		}

		if ( quote.reserved_credits > 0 ) {
			parts.push( formatBillingLine( config.i18n.creditsReserved, quote.reserved_credits ) );
		}

		$billing.removeAttr( 'hidden' ).text( parts.join( ' · ' ) );

		if ( quote.can_afford === false ) {
			state.billingBlocked = true;
			showCreditsSalesNotice( '[data-fashinola-error]', config.i18n.insufficientCredits );
		} else {
			if ( state.billingBlocked ) {
				showNotice( '[data-fashinola-error]', '' );
			}

			state.billingBlocked = false;
		}

		updateComposerState();
	}

	function loadBillingQuote() {
		var $billing = $modal.find( '[data-fashinola-billing]' );

		if ( ! config.configured ) {
			$billing.attr( 'hidden', true ).text( '' );
			return;
		}

		restRequest( 'GET', '/billing/quote' )
			.done( function ( quote ) {
				renderBillingQuote( quote );
			} )
			.fail( function ( xhr ) {
				state.billingReady = true;
				state.billingBlocked = false;
				$billing.attr( 'hidden', true ).text( '' );
				updateComposerState();
				if ( config.i18n.billingUnavailable && xhr && xhr.status >= 400 ) {
					showNotice( '[data-fashinola-error]', extractError( xhr ) || config.i18n.billingUnavailable );
				}
			} );
	}

	function openModal( garmentAttachmentId ) {
		var preselectedGarmentId = parseInt( garmentAttachmentId, 10 ) || 0;

		syncOutputCompressionVisibility();

		state.modelAttachmentId = 0;
		state.garmentAttachmentId = 0;
		state.generationId = 0;
		state.billingBlocked = false;
		state.billingReady = ! config.configured;
		clearPoll();
		setGenerating( false );

		showNotice( '[data-fashinola-error]', '' );
		showNotice( '[data-fashinola-status]', '' );
		showNotice(
			'[data-fashinola-not-configured]',
			config.configured ? '' : config.i18n.notConfigured
		);

		setPreview( '[data-fashinola-model-preview]', 0 );
		setPreview( '[data-fashinola-garment-preview]', 0 );
		setPreview( '[data-fashinola-result-preview]', 0 );
		$modal.find( '[data-fashinola-result-meta]' ).empty();
		$modal.find( '[data-fashinola-product-images]' ).attr( 'hidden', true ).empty();
		$modal.find( '[data-fashinola-url-import]' ).attr( 'hidden', true );
		$modal.find( '[data-fashinola-reveal-url]' ).attr( 'aria-expanded', 'false' );
		$modal.find( '[data-fashinola-garment-product]' ).attr( 'aria-expanded', 'false' );
		setStep( 'form' );

		if ( preselectedGarmentId > 0 ) {
			loadAttachmentPreview( preselectedGarmentId, '[data-fashinola-garment-preview]' );
		} else {
			updateComposerState();
		}

		loadBillingQuote();

		$modal.removeAttr( 'hidden' ).attr( 'aria-hidden', 'false' );
		$( document.body ).addClass( 'fashinola-modal-open' );
	}

	function closeModal() {
		var generationInFlight = !!state.pollTimer && state.generationId > 0;

		clearPoll();
		setGenerating( false );
		closeResultLightbox();
		$modal.attr( 'hidden', true ).attr( 'aria-hidden', 'true' );
		$( document.body ).removeClass( 'fashinola-modal-open' );

		if ( generationInFlight ) {
			showBackgroundProcessingNotice();
		}
	}

	function showBackgroundProcessingNotice() {
		var $metaBox = $( '#fashinola-product-tryon .inside' );

		if ( ! $metaBox.length || ! config.i18n.backgroundProcessing ) {
			return;
		}

		$metaBox.find( '.fashinola-background-notice' ).remove();

		var html =
			'<div class="notice notice-info fashinola-background-notice"><p>' +
			config.i18n.backgroundProcessing +
			'</p>';

		if ( config.generationsUrl && config.i18n.viewGenerations ) {
			html +=
				'<p><a href="' + config.generationsUrl + '">' +
				config.i18n.viewGenerations +
				'</a></p>';
		}

		html += '</div>';

		$metaBox.prepend( html );
	}

	function clearPoll() {
		if ( state.pollTimer ) {
			window.clearInterval( state.pollTimer );
			state.pollTimer = null;
		}
	}

	function loadAttachmentPreview( attachmentId, selector ) {
		if ( ! window.wp || ! wp.media ) {
			return;
		}

		var attachment = wp.media.attachment( attachmentId );
		attachment.fetch().then( function () {
			setPreview( selector, attachmentId, attachment.get( 'url' ) );
		} );
	}

	function openMediaFrame( callback ) {
		var frame = wp.media( {
			title: config.i18n.modalTitle,
			button: { text: config.i18n.selectMediaLibrary },
			library: { type: 'image' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			callback( attachment );
		} );

		frame.open();
	}

	function openUploadFrame( callback ) {
		var frame = wp.media( {
			title: config.i18n.uploadNew,
			button: { text: config.i18n.uploadNew },
			library: { type: 'image' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first().toJSON();
			callback( attachment );
		} );

		frame.open();
	}

	function setPreviewLoading( selector ) {
		var $preview = $modal.find( selector );

		$preview
			.addClass( 'is-loading' )
			.html(
				'<div class="fashinola-preview__loading" role="status" aria-live="polite">' +
				'<span class="spinner is-active" aria-hidden="true"></span>' +
				'<span class="fashinola-preview__loading-text">' + config.i18n.importingFromUrl + '</span>' +
				'</div>'
			);
	}

	function importUrl( url, context, previewSelector, $controls, callback ) {
		var trimmedUrl = String( url || '' ).trim();

		if ( ! trimmedUrl ) {
			showNotice( '[data-fashinola-error]', config.i18n.urlRequired );
			return;
		}

		showNotice( '[data-fashinola-error]', '' );
		setPreviewLoading( previewSelector );
		$controls.prop( 'disabled', true );

		restRequest( 'POST', '/media/import-url', { url: trimmedUrl, context: context } )
			.done( function ( response ) {
				callback( response );
			} )
			.fail( function ( xhr ) {
				setPreview( previewSelector, 0 );
				showNotice( '[data-fashinola-error]', extractError( xhr ) );
			} )
			.always( function () {
				$controls.prop( 'disabled', false );
				$modal.find( previewSelector ).removeClass( 'is-loading' );
			} );
	}

	function extractErrorCode( xhr ) {
		var payload = xhr && xhr.responseJSON;

		if ( payload && payload.code ) {
			return payload.code;
		}

		return '';
	}

	function extractError( xhr ) {
		var payload = xhr.responseJSON;

		if ( payload && payload.message ) {
			return payload.message;
		}

		if ( payload && payload.data && payload.data.message ) {
			return payload.data.message;
		}

		return config.i18n.failed;
	}

	function showRequestError( xhr ) {
		var message = extractError( xhr );
		var code = extractErrorCode( xhr );

		if ( creditsSalesErrorCodes[ code ] ) {
			showCreditsSalesNotice( '[data-fashinola-error]', message );
			return;
		}

		showNotice( '[data-fashinola-error]', message );
	}

	function normalizeOutputFormat( format ) {
		format = String( format || '' ).toLowerCase();

		if ( format === 'jpg' ) {
			return 'jpeg';
		}

		return format;
	}

	function outputFormatSupportsCompression( format ) {
		format = normalizeOutputFormat( format );

		return format === 'jpeg' || format === 'webp';
	}

	function syncOutputCompressionVisibility() {
		var format = $modal.find( '[data-fashinola-setting="output_format"]' ).val() || state.settings.output_format;
		var visible = outputFormatSupportsCompression( format );
		var $row = $modal.find( '[data-fashinola-output-compression-row]' );

		if ( visible ) {
			$row.removeAttr( 'hidden' );
		} else {
			$row.attr( 'hidden', 'hidden' );
		}
	}

	function populateSettings() {
		Object.keys( config.options || {} ).forEach( function ( key ) {
			var $field = $modal.find( '[data-fashinola-setting="' + key + '"]' );
			var options = config.options[ key ] || [];
			if ( $field.is( 'select' ) ) {
				$field.empty();
				options.forEach( function ( option ) {
					$field.append(
						$( '<option>', { value: option.value, text: option.label } )
					);
				} );
				$field.val( state.settings[ key ] );
			}
		} );

		$modal.find( '[data-fashinola-setting="num_images"]' ).val( state.settings.num_images );
		$modal.find( '[data-fashinola-setting="output_compression"]' ).val( state.settings.output_compression );
		$modal.find( '[data-fashinola-setting="enable_safety_checker"]' ).prop(
			'checked',
			!! state.settings.enable_safety_checker
		);
		syncOutputCompressionVisibility();
		renderCategoryCards();
		updateComposerState();
	}

	function renderCategoryCards() {
		var $select = $modal.find( '[data-fashinola-setting="category"]' );
		var $cards = $modal.find( '[data-fashinola-category-cards]' );
		var hints = config.i18n.categoryHints || {};

		if ( ! $cards.length ) {
			return;
		}

		$cards.empty();

		$select.find( 'option' ).each( function () {
			var value = $( this ).val();
			var hint = hints[ value ] || '';
			var $card = $( '<button>', {
				type: 'button',
				class: 'fashinola-choice',
				'data-value': value,
			} );

			$card.append( $( '<span>', {
				class: 'fashinola-choice__label',
				text: $( this ).text(),
			} ) );

			if ( hint ) {
				$card.append( $( '<span>', {
					class: 'fashinola-choice__hint',
					text: hint,
				} ) );
			}

			$card.on( 'click', function () {
				$select.val( value );
				syncCategoryCards();
			} );

			$cards.append( $card );
		} );

		syncCategoryCards();
	}

	function syncCategoryCards() {
		var value = String( $modal.find( '[data-fashinola-setting="category"]' ).val() || '' );

		$modal.find( '[data-fashinola-category-cards] .fashinola-choice' ).each( function () {
			var selected = String( $( this ).attr( 'data-value' ) ) === value;

			$( this )
				.toggleClass( 'is-selected', selected )
				.attr( 'aria-pressed', selected ? 'true' : 'false' );
		} );
	}

	function optionLabel( group, value ) {
		var options = ( config.options && config.options[ group ] ) || [];
		var match = value;

		options.forEach( function ( option ) {
			if ( String( option.value ) === String( value ) ) {
				match = option.label;
			}
		} );

		return match;
	}

	function readSettingsFromForm() {
		Object.keys( state.settings ).forEach( function ( key ) {
			var $field = $modal.find( '[data-fashinola-setting="' + key + '"]' );
			if ( ! $field.length ) {
				return;
			}
			if ( $field.is( ':checkbox' ) ) {
				state.settings[ key ] = $field.is( ':checked' );
			} else {
				state.settings[ key ] = $field.val();
			}
		} );
	}

	function generate() {
		if ( ! config.configured ) {
			showNotice( '[data-fashinola-not-configured]', config.i18n.notConfigured );
			return;
		}

		if ( ! state.modelAttachmentId ) {
			showNotice( '[data-fashinola-error]', config.i18n.selectModel );
			return;
		}

		if ( ! state.garmentAttachmentId ) {
			showNotice( '[data-fashinola-error]', config.i18n.selectGarment );
			return;
		}

		var productId = state.productId || config.productId;
		if ( ! productId ) {
			showNotice( '[data-fashinola-error]', config.i18n.saveProductFirst );
			return;
		}

		readSettingsFromForm();
		showNotice( '[data-fashinola-error]', '' );
		showNotice( '[data-fashinola-status]', config.i18n.processing );
		setGenerating( true );

		var payload = Object.assign( {}, state.settings, {
			product_id: productId,
			model_attachment_id: state.modelAttachmentId,
			garment_attachment_id: state.garmentAttachmentId,
			num_images: parseInt( state.settings.num_images, 10 ) || 1,
			output_compression: parseInt( state.settings.output_compression, 10 ) || 80,
		} );

		restRequest( 'POST', '/generations', payload )
			.done( function ( response ) {
				state.generationId = response.id;
				startPolling();
			} )
			.fail( function ( xhr ) {
				showRequestError( xhr );
				showNotice( '[data-fashinola-status]', '' );
				setGenerating( false );
			} );
	}

	function startPolling() {
		clearPoll();
		pollGeneration();
		state.pollTimer = window.setInterval( pollGeneration, 4000 );
	}

	function pollGeneration() {
		if ( ! state.generationId || state.polling ) {
			return;
		}

		state.polling = true;

		restRequest( 'GET', '/generations/' + state.generationId )
			.done( function ( response ) {
				handleGenerationUpdate( response );
			} )
			.fail( function ( xhr ) {
				showRequestError( xhr );
				clearPoll();
				showNotice( '[data-fashinola-status]', '' );
				setGenerating( false );
			} )
			.always( function () {
				state.polling = false;
			} );
	}

	function handleGenerationUpdate( response ) {
		if ( response.status === 'failed' ) {
			clearPoll();
			showNotice( '[data-fashinola-status]', '' );
			showNotice( '[data-fashinola-error]', response.error_message || config.i18n.failed );
			setGenerating( false );
			return;
		}

		if ( response.status === 'imported' || response.status === 'completed' ) {
			clearPoll();
			showNotice( '[data-fashinola-status]', config.i18n.completed );
			showNotice( '[data-fashinola-error]', '' );
			setGenerating( false );
			loadBillingQuote();
			renderResult( response );
			return;
		}

		showNotice( '[data-fashinola-status]', config.i18n.processing );
	}

	function renderResult( response ) {
		var previewUrl = response.result_preview_url || response.result_full_url;
		var fullUrl = response.result_full_url || response.result_preview_url;

		setStep( 'result' );
		setPreview(
			'[data-fashinola-result-preview]',
			response.result_attachment_id,
			previewUrl,
			fullUrl
		);

		var chips = [
			optionLabel( 'category', response.category ),
			optionLabel( 'garment_photo_type', response.garment_photo_type ),
			optionLabel( 'background', response.background ),
			optionLabel( 'output_format', response.output_format ),
		];
		var metaHtml = '<ul class="fashinola-result-chips">';

		chips.forEach( function ( chip ) {
			if ( ! chip ) {
				return;
			}

			metaHtml += '<li>' + escapeHtml( chip ) + '</li>';
		} );

		metaHtml += '</ul><p class="fashinola-result__note">' + escapeHtml( config.i18n.resultHint ) + '</p>';

		$modal.find( '[data-fashinola-result-meta]' ).html( metaHtml );
	}

	function loadProductImages() {
		var productId = state.productId || config.productId;
		var $picker = $modal.find( '[data-fashinola-product-images]' );
		var $toggle = $modal.find( '[data-fashinola-garment-product]' );

		if ( ! $picker.is( '[hidden]' ) && $picker.children().length ) {
			$picker.attr( 'hidden', true );
			$toggle.attr( 'aria-expanded', 'false' );
			return;
		}

		restRequest( 'GET', '/products/' + productId + '/images' )
			.done( function ( images ) {
				$picker.empty().removeAttr( 'hidden' );
				$toggle.attr( 'aria-expanded', 'true' );
				$picker.append( $( '<p>', {
					class: 'fashinola-product-image-picker__title',
					text: config.i18n.productImages,
				} ) );

				if ( ! images || ! images.length ) {
					$picker.append( $( '<p>', {
						class: 'fashinola-product-image-picker__empty',
						text: config.i18n.noProductImages,
					} ) );
					return;
				}

				images.forEach( function ( image ) {
					var selected = parseInt( image.id, 10 ) === state.garmentAttachmentId;
					var thumbnail = image.thumbnail || image.url;
					var original = image.url;
					var $button = $( '<button>', {
						type: 'button',
						class: 'fashinola-product-image-option' + ( selected ? ' is-selected' : '' ),
						'aria-pressed': selected ? 'true' : 'false',
						'aria-label': image.label,
					} );

					$button.append( $( '<img>', { src: thumbnail, alt: '' } ) );
					$button.append( $( '<span>', {
						class: 'fashinola-product-image-option__label',
						text: image.label,
					} ) );
					$button.on( 'click', function () {
						setPreview( '[data-fashinola-garment-preview]', image.id, original );
						$picker.attr( 'hidden', true );
						$toggle.attr( 'aria-expanded', 'false' );
					} );
					$picker.append( $button );
				} );
			} )
			.fail( function ( xhr ) {
				showNotice( '[data-fashinola-error]', extractError( xhr ) );
			} );
	}

	function buildGalleryActionHtml( attachmentId, productId ) {
		return (
			'<div class="fashinola-gallery-action">' +
			'<button type="button" class="fashinola-open-tryon" data-product-id="' + productId + '" data-garment-attachment-id="' + attachmentId + '" aria-label="' + escapeHtml( config.i18n.galleryTryOnLabel ) + '">' +
			'<span class="fashinola-open-tryon__mark" aria-hidden="true"></span>' +
			'<span class="fashinola-open-tryon__label">' + escapeHtml( config.i18n.galleryTryOn ) + '</span>' +
			'</button></div>'
		);
	}

	function ensureGalleryActions() {
		var productId = state.productId || config.productId;

		if ( ! productId ) {
			return;
		}

		$( '#product_images_container ul.product_images > li.image' ).each( function () {
			var $item = $( this );

			if ( 'video' === $item.attr( 'data-media_type' ) || $item.hasClass( 'video' ) ) {
				$item.find( '.fashinola-gallery-action, li.fashinola-gallery-action' ).remove();
				return;
			}

			$item.find( 'li.fashinola-gallery-action' ).remove();

			if ( ! $item.children( '.fashinola-gallery-media' ).length ) {
				$item.children( 'img, video, ul.actions' ).wrapAll( '<div class="fashinola-gallery-media"></div>' );
			}

			var attachmentId = parseInt( $item.attr( 'data-attachment_id' ), 10 );

			if ( ! attachmentId ) {
				return;
			}

			var $action = $item.children( '.fashinola-gallery-action' );

			if ( ! $action.length ) {
				$item.append( buildGalleryActionHtml( attachmentId, productId ) );
				return;
			}

			$action.find( '.fashinola-open-tryon' )
				.attr( 'data-product-id', productId )
				.attr( 'data-garment-attachment-id', attachmentId );
		} );
	}

	function addFeaturedImageAction() {
		var featuredId = parseInt( $( '#_thumbnail_id' ).val(), 10 );

		if ( ! featuredId || featuredId < 1 ) {
			return;
		}

		if ( $( '#postimagediv .fashinola-featured-action' ).length ) {
			return;
		}

		$( '#postimagediv .inside' ).append(
			'<p class="fashinola-featured-action">' +
			'<button type="button" class="button button-secondary fashinola-open-tryon fashinola-open-tryon--featured" data-garment-attachment-id="' + featuredId + '">' +
			'<span class="fashinola-open-tryon__mark" aria-hidden="true"></span>' +
			'<span class="fashinola-open-tryon__label">' + escapeHtml( config.i18n.virtualTryOnFeatured ) + '</span>' +
			'</button></p>'
		);
	}

	function initHelpTips() {
		if ( ! $.fn.tipTip ) {
			return;
		}

		$modal.find( '.woocommerce-help-tip' ).tipTip( {
			attribute: 'data-tip',
			fadeIn: 50,
			fadeOut: 50,
			delay: 200,
			keepAlive: true,
		} );
	}

	function openCategoryInfoModal( trigger ) {
		if ( ! $categoryInfoModal.length ) {
			return;
		}

		categoryInfoTrigger = trigger || null;
		$categoryInfoModal.removeAttr( 'hidden' ).attr( 'aria-hidden', 'false' );
		$categoryInfoModal.find( '[data-fashinola-category-info-close].fashinola-modal__close' ).trigger( 'focus' );
	}

	function closeCategoryInfoModal() {
		if ( ! $categoryInfoModal.length || $categoryInfoModal.is( '[hidden]' ) ) {
			return;
		}

		$categoryInfoModal.attr( 'hidden', true ).attr( 'aria-hidden', 'true' );

		if ( categoryInfoTrigger && categoryInfoTrigger.focus ) {
			categoryInfoTrigger.focus();
		}

		categoryInfoTrigger = null;
	}

	function openResultLightbox( trigger ) {
		var url = state.resultFullUrl;

		if ( ! $resultLightbox.length || ! url ) {
			return;
		}

		resultLightboxTrigger = trigger || null;
		$resultLightbox.find( '[data-fashinola-result-lightbox-image]' ).attr( 'src', url );
		$resultLightbox.removeAttr( 'hidden' ).attr( 'aria-hidden', 'false' );
		$resultLightbox.find( '[data-fashinola-result-lightbox-close].fashinola-modal__close' ).trigger( 'focus' );
	}

	function closeResultLightbox() {
		if ( ! $resultLightbox.length || $resultLightbox.is( '[hidden]' ) ) {
			return;
		}

		$resultLightbox.attr( 'hidden', true ).attr( 'aria-hidden', 'true' );
		$resultLightbox.find( '[data-fashinola-result-lightbox-image]' ).removeAttr( 'src' );

		if ( resultLightboxTrigger && resultLightboxTrigger.focus ) {
			resultLightboxTrigger.focus();
		}

		resultLightboxTrigger = null;
	}

	function bindEvents() {
		$( document ).on( 'click', '.fashinola-open-tryon', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();
			var garmentId = parseInt( $( this ).data( 'garment-attachment-id' ), 10 ) || 0;
			var productId = parseInt( $( this ).data( 'product-id' ), 10 ) || config.productId;
			state.productId = productId;
			openModal( garmentId );
		} );

		$modal.on( 'click', '[data-fashinola-close], .fashinola-modal__backdrop', closeModal );

		$modal.on( 'click', '[data-fashinola-category-info-open]', function ( event ) {
			event.preventDefault();
			openCategoryInfoModal( this );
		} );

		$( document ).on(
			'click',
			'#fashinola-category-info-modal [data-fashinola-category-info-close], #fashinola-category-info-modal .fashinola-modal__backdrop',
			function () {
				closeCategoryInfoModal();
			}
		);

		$modal.on( 'click', '[data-fashinola-open-result]', function ( event ) {
			event.preventDefault();
			openResultLightbox( this );
		} );

		$( document ).on(
			'click',
			'#fashinola-result-lightbox [data-fashinola-result-lightbox-close], #fashinola-result-lightbox .fashinola-modal__backdrop',
			function () {
				closeResultLightbox();
			}
		);

		$modal.on( 'click', '[data-fashinola-swap-images]', function () {
			swapImages();
		} );

		$modal.on( 'click', '[data-fashinola-clear]', function () {
			var kind = $( this ).attr( 'data-fashinola-clear' );
			var selector = 'model' === kind ? '[data-fashinola-model-preview]' : '[data-fashinola-garment-preview]';

			setPreview( selector, 0 );
		} );

		$modal.on( 'click', '[data-fashinola-reveal-url]', function () {
			var which = $( this ).attr( 'data-fashinola-reveal-url' );
			var $row = $modal.find( '[data-fashinola-url-import="' + which + '"]' );
			var expanded = $row.is( '[hidden]' );

			if ( expanded ) {
				$row.removeAttr( 'hidden' );
				$row.find( 'input' ).trigger( 'focus' );
			} else {
				$row.attr( 'hidden', true );
			}

			$( this ).attr( 'aria-expanded', expanded ? 'true' : 'false' );
		} );

		$modal.on( 'keydown', '#fashinola-model-url, #fashinola-garment-url', function ( event ) {
			if ( event.key !== 'Enter' ) {
				return;
			}

			event.preventDefault();

			if ( this.id === 'fashinola-model-url' ) {
				$modal.find( '[data-fashinola-model-import-url]' ).trigger( 'click' );
				return;
			}

			$modal.find( '[data-fashinola-garment-import-url]' ).trigger( 'click' );
		} );

		$modal.on( 'click', '[data-fashinola-model-library]', function () {
			openMediaFrame( function ( attachment ) {
				setPreview( '[data-fashinola-model-preview]', attachment.id, attachment.url );
			} );
		} );

		$modal.on( 'click', '[data-fashinola-model-upload]', function () {
			openUploadFrame( function ( attachment ) {
				setPreview( '[data-fashinola-model-preview]', attachment.id, attachment.url );
			} );
		} );

		$modal.on( 'click', '[data-fashinola-garment-library]', function () {
			openMediaFrame( function ( attachment ) {
				setPreview( '[data-fashinola-garment-preview]', attachment.id, attachment.url );
			} );
		} );

		$modal.on( 'click', '[data-fashinola-garment-upload]', function () {
			openUploadFrame( function ( attachment ) {
				setPreview( '[data-fashinola-garment-preview]', attachment.id, attachment.url );
			} );
		} );

		$modal.on( 'click', '[data-fashinola-model-import-url]', function () {
			var $button = $( this );
			importUrl(
				$( '#fashinola-model-url' ).val(),
				config.i18n.modelImage,
				'[data-fashinola-model-preview]',
				$button.add( '#fashinola-model-url' ),
				function ( response ) {
					setPreview( '[data-fashinola-model-preview]', response.attachment_id, response.preview_url );
				}
			);
		} );

		$modal.on( 'click', '[data-fashinola-garment-import-url]', function () {
			var $button = $( this );
			importUrl(
				$( '#fashinola-garment-url' ).val(),
				config.i18n.garmentImage,
				'[data-fashinola-garment-preview]',
				$button.add( '#fashinola-garment-url' ),
				function ( response ) {
					setPreview( '[data-fashinola-garment-preview]', response.attachment_id, response.preview_url );
				}
			);
		} );

		$modal.on( 'click', '[data-fashinola-garment-product]', loadProductImages );
		$modal.on( 'change', '[data-fashinola-setting="output_format"]', syncOutputCompressionVisibility );
		$modal.on( 'click', '[data-fashinola-generate]', generate );

		$modal.on( 'click', '[data-fashinola-add-gallery]', function () {
			restRequest( 'POST', '/generations/' + state.generationId + '/gallery' )
				.done( function ( response ) {
					showNotice( '[data-fashinola-status]', response.message );
				} )
				.fail( function ( xhr ) {
					showNotice( '[data-fashinola-error]', extractError( xhr ) );
				} );
		} );

		$modal.on( 'click', '[data-fashinola-try-another]', function () {
			setPreview( '[data-fashinola-model-preview]', 0 );
			setStep( 'form' );
			showNotice( '[data-fashinola-status]', '' );
		} );

		$modal.on( 'click', '[data-fashinola-generate-again]', function () {
			setStep( 'form' );
			showNotice( '[data-fashinola-status]', '' );
			generate();
		} );

		$( document ).on( 'keydown', function ( event ) {
			if ( event.key !== 'Escape' ) {
				return;
			}

			if ( $resultLightbox.length && ! $resultLightbox.is( '[hidden]' ) ) {
				closeResultLightbox();
				return;
			}

			if ( $categoryInfoModal.length && ! $categoryInfoModal.is( '[hidden]' ) ) {
				closeCategoryInfoModal();
				return;
			}

			if ( $modal.is( '[hidden]' ) ) {
				return;
			}

			closeModal();
		} );
	}

	$( function () {
		populateSettings();
		initHelpTips();
		bindEvents();
		ensureGalleryActions();
		addFeaturedImageAction();

		var galleryTarget = document.getElementById( 'product_images_container' );
		if ( galleryTarget && window.MutationObserver ) {
			new window.MutationObserver( ensureGalleryActions ).observe(
				galleryTarget,
				{ childList: true, subtree: true }
			);
		}

		var featuredImageTarget = document.getElementById( 'postimagediv' );
		if ( featuredImageTarget && window.MutationObserver ) {
			new window.MutationObserver( addFeaturedImageAction ).observe(
				featuredImageTarget,
				{ childList: true, subtree: true }
			);
		}
	} );
}( jQuery, window.fashinolaProductEditor ) );
