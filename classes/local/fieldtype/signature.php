<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_pdfsigner\local\fieldtype;

use stdClass;

/**
 * Hand drawn signature, sent from the browser as a PNG data URL.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signature extends base {
    /** Largest accepted image, bytes. */
    public const MAXBYTES = 512 * 1024;

    #[\Override]
    public function get_type(): string {
        return 'signature';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_signature', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_input(): string {
        return self::INPUT_SIGNATURE;
    }

    #[\Override]
    public function get_default_size(): array {
        return [0.3, 0.07];
    }

    #[\Override]
    public function store_value(): bool {
        return false;
    }

    #[\Override]
    public function clean_value(stdClass $field, string $value): string {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $prefix = 'data:image/png;base64,';
        if (strpos($value, $prefix) !== 0) {
            throw new \moodle_exception('invalidsignature', 'mod_pdfsigner');
        }
        $binary = base64_decode(substr($value, strlen($prefix)), true);
        if ($binary === false || strlen($binary) > self::MAXBYTES || strncmp($binary, "\x89PNG\r\n\x1a\n", 8) !== 0) {
            throw new \moodle_exception('invalidsignature', 'mod_pdfsigner');
        }
        // Re-encode through GD so only a plain, well formed PNG ever reaches TCPDF.
        $img = @imagecreatefromstring($binary);
        if (!$img) {
            throw new \moodle_exception('invalidsignature', 'mod_pdfsigner');
        }
        imagesavealpha($img, true);
        ob_start();
        imagepng($img);
        $clean = ob_get_clean();
        imagedestroy($img);
        return $clean;
    }

    #[\Override]
    public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void {
        // The '@' prefix tells TCPDF the argument is image data, 'CM' fits it centred in the box.
        $pdf->Image('@' . $value, $x, $y, $w, $h, 'PNG', '', '', false, 300, '', false, false, 0, 'CM');
    }
}
