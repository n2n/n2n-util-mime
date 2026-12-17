<?php
/*
 * Copyright (c) 2012-2016, Hofmänner New Media.
 * DO NOT ALTER OR REMOVE COPYRIGHT NOTICES OR THIS FILE HEADER.
 *
 * This file is part of the N2N FRAMEWORK.
 *
 * The N2N FRAMEWORK is free software: you can redistribute it and/or modify it under the terms of
 * the GNU Lesser General Public License as published by the Free Software Foundation, either
 * version 2.1 of the License, or (at your option) any later version.
 *
 * N2N is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details: http://www.gnu.org/licenses/
 *
 * The following people participated in this project:
 *
 * Andreas von Burg.....: Architect, Lead Developer
 * Bert Hofmänner.......: Idea, Frontend UI, Community Leader, Marketing
 * Thomas Günther.......: Developer, Hangar
 */
namespace n2n\util\mime;

use n2n\util\io\IoUtils;
use n2n\util\ex\ExUtils;

/**
 * Maps file extensions to media (MIME) types and back, based on the mappings in {@see self::MIME_TYPES_FILE}.
 *
 * Extensions and media types are compared case-insensitively. Extensions may be passed with or without leading dot
 * and parameters of media types (e.g. <code>; charset=UTF-8</code>) are ignored.
 */
class MimeUtils {
	const MIME_TYPES_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'mime.types';

	/**
	 * Media types which content detection (e.g. {@see mime_content_type()}, libmagic) commonly reports for files with
	 * these extensions, in addition to the media types in {@see self::MIME_TYPES_FILE}. They are returned by
	 * {@see self::getMimeTypesByExtension()} after the types of the file, so they never become the preferred type.
	 */
	const DETECTED_MIME_TYPE_ALIASES = [
		'csv' => ['text/plain', 'application/csv'],
		'svg' => ['image/svg', 'text/xml', 'application/xml'],
		'xml' => ['text/xml'],
		'json' => ['text/plain'],
		'docx' => ['application/zip'],
		'xlsx' => ['application/zip'],
		'pptx' => ['application/zip'],
		'odt' => ['application/zip'],
		'ods' => ['application/zip'],
		'odp' => ['application/zip'],
		'doc' => ['application/CDFV2', 'application/x-ole-storage'],
		'xls' => ['application/CDFV2', 'application/x-ole-storage'],
		'ppt' => ['application/CDFV2', 'application/x-ole-storage'],
		'mp3' => ['audio/mp3', 'audio/x-mp3'],
		'wav' => ['audio/wav', 'audio/wave']
	];

	/**
	 * @var string[][]|null lower case extension => media types
	 */
	private static ?array $extensionMimeTypes = null;
	/**
	 * @var string[][]|null lower case media type => extensions
	 */
	private static ?array $mimeTypeExtensions = null;

	/**
	 * @param string $extension e.g. <code>png</code> or <code>.png</code>
	 * @return string|null the preferred media type of the extension, null if the extension is unknown.
	 */
	static function getMimeTypeByExtension(string $extension): ?string {
		return self::getMimeTypesByExtension($extension)[0] ?? null;
	}

	/**
	 * @param string $extension e.g. <code>png</code> or <code>.png</code>
	 * @return string[] all media types of the extension, the preferred one first, followed by the
	 * 		{@see self::DETECTED_MIME_TYPE_ALIASES}. Empty if the extension is unknown.
	 */
	static function getMimeTypesByExtension(string $extension): array {
		self::load();
		return self::$extensionMimeTypes[self::normalizeExtension($extension)] ?? [];
	}

	/**
	 * @param string $mimeType e.g. <code>image/jpeg</code>
	 * @return string|null the preferred extension of the media type (without leading dot), null if the media type is
	 * 		unknown.
	 */
	static function getExtensionByMimeType(string $mimeType): ?string {
		return self::getExtensionsByMimeType($mimeType)[0] ?? null;
	}

	/**
	 * @param string $mimeType e.g. <code>image/jpeg</code>
	 * @return string[] all extensions of the media type (without leading dot), the preferred one first. Empty if the
	 * 		media type is unknown.
	 */
	static function getExtensionsByMimeType(string $mimeType): array {
		self::load();
		return self::$mimeTypeExtensions[self::normalizeMimeType($mimeType)] ?? [];
	}

	private static function normalizeExtension(string $extension): string {
		return mb_strtolower(ltrim(trim($extension), '.'));
	}

	private static function normalizeMimeType(string $mimeType): string {
		return mb_strtolower(trim(explode(';', $mimeType, 2)[0]));
	}

	private static function load(): void {
		if (self::$extensionMimeTypes !== null) {
			return;
		}

		$lines = ExUtils::try(fn () => IoUtils::file(self::MIME_TYPES_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));

		$extensionMimeTypes = [];
		$mimeTypeExtensions = [];
		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === '' || str_starts_with($line, '#')) {
				continue;
			}

			$parts = preg_split('/\s+/', $line);
			$mimeType = array_shift($parts);
			$mimeTypeKey = self::normalizeMimeType($mimeType);
			foreach ($parts as $extension) {
				$extension = self::normalizeExtension($extension);
				if (!in_array($mimeType, $extensionMimeTypes[$extension] ?? [], true)) {
					$extensionMimeTypes[$extension][] = $mimeType;
				}
				if (!in_array($extension, $mimeTypeExtensions[$mimeTypeKey] ?? [], true)) {
					$mimeTypeExtensions[$mimeTypeKey][] = $extension;
				}
			}
		}

		foreach (self::DETECTED_MIME_TYPE_ALIASES as $extension => $mimeTypes) {
			foreach ($mimeTypes as $mimeType) {
				if (!in_array($mimeType, $extensionMimeTypes[$extension] ?? [], true)) {
					$extensionMimeTypes[$extension][] = $mimeType;
				}
			}
		}

		self::$extensionMimeTypes = $extensionMimeTypes;
		self::$mimeTypeExtensions = $mimeTypeExtensions;
	}
}
