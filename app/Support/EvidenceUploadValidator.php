<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class EvidenceUploadValidator
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    public const MAX_BYTES = 2097152; // 2 MB

    public const FORMAT_ERROR_MESSAGE = 'Berkas bukti dokumen harus berformat: pdf, doc, docx, xls, xlsx, jpg, jpeg, png. Ukuran maksimal 2 MB.';

    public const SIZE_ERROR_MESSAGE = 'Ukuran berkas bukti dokumen melebihi batas maksimal 2 MB. Format yang diterima: pdf, doc, docx, xls, xlsx, jpg, jpeg, png.';

    public const URL_ERROR_MESSAGE = 'Format tautan bukti dokumen tidak valid. Gunakan URL lengkap yang diawali http:// atau https:// (misalnya tautan Google Drive).';

    /**
     * Memeriksa file bukti pada request (termasuk kegagalan upload level PHP seperti UPLOAD_ERR_INI_SIZE)
     * dan mengembalikan pesan error Bahasa Indonesia atau null bila sah.
     */
    public static function validateFromRequest(Request $request, string $inputKey): ?string
    {
        $rawError = self::extractRawPhpUploadError($inputKey);
        if ($rawError !== null && $rawError !== UPLOAD_ERR_OK && $rawError !== UPLOAD_ERR_NO_FILE) {
            if (in_array($rawError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return self::SIZE_ERROR_MESSAGE;
            }

            return 'Berkas bukti dokumen gagal diunggah sempurna. Silakan pilih ulang berkas (maksimal 2 MB).';
        }

        if (! $request->hasFile($inputKey)) {
            return null;
        }

        $file = $request->file($inputKey);
        if (! $file instanceof UploadedFile) {
            return self::FORMAT_ERROR_MESSAGE;
        }

        return self::validateFile($file);
    }

    /**
     * Memvalidasi tautan eksternal bukti dokumen (Google Drive / repositori).
     *
     * @return array{url: ?string, error: ?string}
     */
    public static function validateUrl(?string $rawUrl): array
    {
        $trimmed = trim((string) ($rawUrl ?? ''));
        if ($trimmed === '') {
            return ['url' => null, 'error' => null];
        }

        if (mb_strlen($trimmed) > 1000) {
            return ['url' => null, 'error' => 'Panjang tautan bukti dokumen maksimal 1000 karakter.'];
        }

        if (! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return ['url' => null, 'error' => self::URL_ERROR_MESSAGE];
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! str_contains($host, '.')) {
            return ['url' => null, 'error' => self::URL_ERROR_MESSAGE];
        }

        return ['url' => $trimmed, 'error' => null];
    }

    public static function validateFile(UploadedFile $file): ?string
    {
        if (! $file->isValid()) {
            if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                return self::SIZE_ERROR_MESSAGE;
            }

            return 'Berkas bukti dokumen tidak valid atau gagal diunggah. Pastikan ukuran maksimal 2 MB.';
        }

        $size = (int) $file->getSize();
        if ($size <= 0) {
            return 'Berkas bukti dokumen kosong (0 byte). Unggah berkas yang berisi data valid.';
        }

        if ($size > self::MAX_BYTES) {
            return self::SIZE_ERROR_MESSAGE;
        }

        $ext = strtolower(trim($file->getClientOriginalExtension()));
        if ($ext === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return self::FORMAT_ERROR_MESSAGE;
        }

        $realPath = $file->getRealPath() ?: $file->getPathname();
        $head = is_string($realPath) && is_file($realPath)
            ? (string) @file_get_contents($realPath, false, null, 0, 1024)
            : '';

        // Tolak tegas biner eksekusi atau skrip yang disamarkan menjadi ekstensi dokumen
        if (
            $head !== '' && (
                str_starts_with($head, 'MZ')
                || str_starts_with($head, "\x7FELF")
                || str_starts_with(ltrim($head), '<?php')
                || str_starts_with($head, '#!')
            )
        ) {
            return self::FORMAT_ERROR_MESSAGE;
        }

        $trimmedHead = ltrim($head, "\xEF\xBB\xBF\r\n\t ");
        $detectedMime = strtolower((string) ($file->getMimeType() ?? ''));

        $signatureValid = match ($ext) {
            'pdf' => str_starts_with($trimmedHead, '%PDF-')
                || str_contains($head, '%PDF-')
                || $detectedMime === 'application/pdf',
            'docx' => str_starts_with($head, "PK\x03\x04")
                || str_starts_with($head, "PK\x05\x06")
                || $detectedMime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => str_starts_with($head, "PK\x03\x04")
                || str_starts_with($head, "PK\x05\x06")
                || $detectedMime === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'doc' => str_starts_with($head, "\xD0\xCF\x11\xE0")
                || str_starts_with($trimmedHead, '{\\rtf')
                || in_array($detectedMime, ['application/msword', 'application/vnd.ms-office', 'application/rtf'], true),
            'xls' => str_starts_with($head, "\xD0\xCF\x11\xE0")
                || in_array($detectedMime, ['application/vnd.ms-excel', 'application/vnd.ms-office'], true),
            'jpg', 'jpeg' => str_starts_with($head, "\xFF\xD8\xFF") || $detectedMime === 'image/jpeg',
            'png' => str_starts_with($head, "\x89PNG\r\n\x1A\n") || $detectedMime === 'image/png',
            default => false,
        };

        return $signatureValid ? null : self::FORMAT_ERROR_MESSAGE;
    }

    private static function extractRawPhpUploadError(string $dotKey): ?int
    {
        $segments = explode('.', $dotKey);
        $top = array_shift($segments);
        if (! $top || ! isset($_FILES[$top]['error'])) {
            return null;
        }

        $cursor = $_FILES[$top]['error'];
        foreach ($segments as $seg) {
            if (! is_array($cursor) || ! array_key_exists($seg, $cursor)) {
                return null;
            }
            $cursor = $cursor[$seg];
        }

        return is_int($cursor) ? $cursor : null;
    }
}
