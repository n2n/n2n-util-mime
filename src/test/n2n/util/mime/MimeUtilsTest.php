<?php

namespace n2n\util\mime;

use PHPUnit\Framework\TestCase;

class MimeUtilsTest extends TestCase {

	/**
	 * @dataProvider commonExtensions
	 */
	function testGetMimeTypeByExtension(string $extension, string $mimeType) {
		$this->assertSame($mimeType, MimeUtils::getMimeTypeByExtension($extension));
	}

	static function commonExtensions(): array {
		return [
			['jpg', 'image/jpeg'], ['jpeg', 'image/jpeg'], ['png', 'image/png'], ['gif', 'image/gif'],
			['webp', 'image/webp'], ['avif', 'image/avif'], ['svg', 'image/svg+xml'], ['pdf', 'application/pdf'],
			['zip', 'application/zip'], ['txt', 'text/plain'], ['csv', 'text/csv'], ['html', 'text/html'],
			['css', 'text/css'], ['js', 'text/javascript'], ['json', 'application/json'], ['woff2', 'font/woff2'],
			['mp4', 'video/mp4'], ['mp3', 'audio/mpeg'],
			['docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
			['xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
			// from section 2 (not in media-types)
			['log', 'text/plain'], ['3gp', 'video/3gpp'], ['bz2', 'application/x-bzip2'],
		];
	}

	function testExtensionNormalized() {
		$this->assertSame('image/jpeg', MimeUtils::getMimeTypeByExtension('.JPG'));
		$this->assertSame('image/jpeg', MimeUtils::getMimeTypeByExtension(' Jpeg '));
	}

	function testUnknownExtension() {
		$this->assertNull(MimeUtils::getMimeTypeByExtension('n2nunknown'));
		$this->assertSame([], MimeUtils::getMimeTypesByExtension('n2nunknown'));
		$this->assertNull(MimeUtils::getMimeTypeByExtension(''));
	}

	function testExtensionWithSeveralMimeTypes() {
		$this->assertSame(['application/x-sh', 'text/x-sh'], MimeUtils::getMimeTypesByExtension('sh'));
		$this->assertSame('application/x-sh', MimeUtils::getMimeTypeByExtension('sh'));
	}

	function testDetectedMimeTypeAliases() {
		$this->assertSame(['text/csv', 'text/plain', 'application/csv'], MimeUtils::getMimeTypesByExtension('csv'));
		$this->assertContains('application/zip', MimeUtils::getMimeTypesByExtension('DOCX'));
		// aliases are never preferred and do not change the reverse mapping
		$this->assertSame('text/csv', MimeUtils::getMimeTypeByExtension('csv'));
		$this->assertNotContains('csv', MimeUtils::getExtensionsByMimeType('text/plain'));
	}

	function testGetExtensionsByMimeType() {
		$this->assertSame(['jpeg', 'jpg', 'jpe', 'jfif'], MimeUtils::getExtensionsByMimeType('image/jpeg'));
		$this->assertSame('jpeg', MimeUtils::getExtensionByMimeType('image/jpeg'));
		$this->assertSame('pdf', MimeUtils::getExtensionByMimeType('application/pdf'));
	}

	function testMimeTypeNormalized() {
		$this->assertSame('jpeg', MimeUtils::getExtensionByMimeType('IMAGE/JPEG'));
		$this->assertContains('txt', MimeUtils::getExtensionsByMimeType('text/plain; charset=UTF-8'));
	}

	function testMimeTypeExtensionsMergedAcrossSections() {
		$extensions = MimeUtils::getExtensionsByMimeType('text/plain');
		$this->assertSame('txt', $extensions[0]);
		$this->assertContains('log', $extensions);
	}

	function testUnknownMimeType() {
		$this->assertNull(MimeUtils::getExtensionByMimeType('application/x-n2n-unknown'));
		$this->assertSame([], MimeUtils::getExtensionsByMimeType('application/x-n2n-unknown'));
	}
}
