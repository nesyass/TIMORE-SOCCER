<?php

namespace App\Services;

use App\Models\AdminRecord;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

class TournamentCertificatePdf
{
    public static function download(AdminRecord $certificate): Response
    {
        $number = 'TSS-T'.$certificate->tournament_id.'-C'.$certificate->id;
        $options = new Options(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml(view('certificates.tournament-pdf', compact('certificate', 'number'))->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
