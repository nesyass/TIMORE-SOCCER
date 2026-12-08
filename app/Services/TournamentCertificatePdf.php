<?php

namespace App\Services;

use App\Models\AdminRecord;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TournamentCertificatePdf
{
    public static function signature(?string $path): ?string
    {
        if (!$path || !preg_match('#^certificate-signatures/[a-f0-9]{64}\.(png|jpe?g)$#D', $path, $matches)) return null;

        $bytes = Storage::disk('local')->get($path);
        $mime = $matches[1] === 'png' ? 'image/png' : 'image/jpeg';

        return $bytes !== null ? 'data:'.$mime.';base64,'.base64_encode($bytes) : null;
    }

    public static function template(AdminRecord $certificate, string $number, bool $preview = true): string
    {
        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('assets/admin/images/timore-crest.png')));
        $signer = data_get($certificate->payload, 'signer');
        $signature = self::signature(data_get($signer, 'image'));

        return view('certificates.tournament-pdf', compact('certificate', 'number', 'logo', 'signer', 'signature', 'preview'))->render();
    }

    public static function download(AdminRecord $certificate): Response
    {
        $number = 'TSS-T'.$certificate->tournament_id.'-C'.$certificate->id;
        $options = new Options(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml(self::template($certificate, $number, preview: false), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
