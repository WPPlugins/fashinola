<?php
/**
 * Simple service container for REST and admin layers.
 *
 * @package Fashinola
 */

namespace Fashinola\Rest;

use Fashinola\Api\Client;
use Fashinola\Generations\GenerationRepository;
use Fashinola\Generations\GenerationService;
use Fashinola\Media\AttachmentValidator;
use Fashinola\Media\ImageImporter;
use Fashinola\Media\RemoteUrlValidator;
use Fashinola\WooCommerce\ProductGalleryService;

defined( 'ABSPATH' ) || exit;

/**
 * Lazily constructs shared plugin services.
 */
class ServiceContainer {

	/** @var GenerationService|null */
	private static $generation_service;

	/** @var ImageImporter|null */
	private static $image_importer;

	/**
	 * @return GenerationService
	 */
	public static function generation_service() {
		if ( null === self::$generation_service ) {
			self::$generation_service = new GenerationService(
				new GenerationRepository(),
				new Client(),
				new AttachmentValidator(),
				self::image_importer(),
				new ProductGalleryService()
			);
		}

		return self::$generation_service;
	}

	/**
	 * @return ImageImporter
	 */
	public static function image_importer() {
		if ( null === self::$image_importer ) {
			self::$image_importer = new ImageImporter(
				new RemoteUrlValidator(),
				new AttachmentValidator()
			);
		}

		return self::$image_importer;
	}
}
