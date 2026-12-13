<?php

namespace App\Services;

use App\Models\Student;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Version;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class StudentCardService
{
    /** Signed-ish identity payload encoded in the card QR (no personal data beyond school/student ids). */
    public function payload(Student $student): string
    {
        return 'SEKOLAHKITA|'.$student->school_id.'|'.$student->id.'|'.($student->nisn ?: $student->nis);
    }

    public function qrDataUri(Student $student): string
    {
        $options = new QROptions([
            'version' => Version::AUTO,
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'outputBase64' => false,
        ]);

        $svg = (new QRCode($options))->render($this->payload($student));

        return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
    }
}
