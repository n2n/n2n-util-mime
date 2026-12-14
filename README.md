# n2n-util-mime

Maps file extensions to media (MIME) types and back, without dependencies outside n2n.

```php
use n2n\util\mime\MimeUtils;

MimeUtils::getMimeTypeByExtension('jpg');            // 'image/jpeg'
MimeUtils::getMimeTypesByExtension('sh');            // ['application/x-sh', 'text/x-sh']
MimeUtils::getExtensionByMimeType('image/jpeg');     // 'jpeg'
MimeUtils::getExtensionsByMimeType('image/jpeg');    // ['jpeg', 'jpg', 'jpe', 'jfif']
```

## Mappings

The mappings are in [`src/app/n2n/util/mime/mime.types`](src/app/n2n/util/mime/mime.types):

1. `/etc/mime.types` of the Debian [media-types](https://salsa.debian.org/debian/media-types) package
   (public domain, based on the IANA media types registry), without types that have no extensions.
2. Extensions media-types does not know, from the previous n2n `mimetypes.conf` (Apache httpd `mime.types`).

To update section 1, replace it with the entries of a newer `/etc/mime.types` that have extensions and remove
extensions from section 2 which are then listed in section 1.

## Detected media type aliases

Content detection (e.g. `mime_content_type()`) often reports other types than the registered ones, e.g. `text/plain`
for `csv` or `application/zip` for `docx`. These are listed in `MimeUtils::DETECTED_MIME_TYPE_ALIASES` and returned by
`getMimeTypesByExtension()` after the registered types, so `getMimeTypeByExtension()` and the reverse lookup are not
affected.
