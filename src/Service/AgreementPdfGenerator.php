<?php

namespace App\Service;

use App\Entity\AcademicSupervisor;
use App\Entity\Application;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class AgreementPdfGenerator
{
    public function __construct(
        private readonly Environment $twig,
        private readonly PdfStorageService $storage
    ) {}

    /** Generate and privately store the agreement PDF; return its storage-relative path. */
    public function generate(Application $application, AcademicSupervisor $supervisor): string
    {
        $profile = $application->getStudentProfile();
        $student = $profile?->getUser();
        $offer = $application->getInternshipOffer();
        $company = $offer?->getCompany();

        if ($profile === null || $student === null || $offer === null || $company === null) {
            throw new \DomainException('The application is missing student or internship details required for the agreement.');
        }

        $html = $this->twig->render('agreement/pdf.html.twig', [
            'application' => $application,
            'profile' => $profile,
            'student' => $student,
            'offer' => $offer,
            'company' => $company,
            'supervisor' => $supervisor,
            'generatedAt' => new \DateTimeImmutable(),
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $this->storage->storeGenerated($pdf->output(), 'agreements');
    }
}
