<?php

namespace App\Jobs\Document;

use App\Abstracts\Job;
use App\Models\Document\Document;
use App\Models\Common\Media;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportDocumentWithAttachments extends Job
{
    protected $document;
    protected $includedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    protected $convertibleExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * Create a new job instance.
     */
    public function __construct(Document $document)
    {
        $this->document = $document;
    }

    /**
     * Execute the job.
     * 
     * @return string Path to the merged PDF
     */
    public function handle()
    {
        // Generate the main document PDF
        $mainPdfPath = $this->generateMainPdf();

        // Get attachments
        $attachments = $this->document->attachment;

        if (empty($attachments) || $attachments->isEmpty()) {
            return $mainPdfPath;
        }

        // Collect all PDF pages
        $allPdfs = [$mainPdfPath];
        $unsupportedAttachments = [];

        foreach ($attachments as $attachment) {
            $extension = strtolower($attachment->extension);

            if ($extension === 'pdf') {
                // Add PDF directly
                $allPdfs[] = $this->getAttachmentPath($attachment);
            } elseif (in_array($extension, $this->convertibleExtensions)) {
                // Convert image to PDF
                $imagePdfPath = $this->convertImageToPdf($attachment);
                if ($imagePdfPath) {
                    $allPdfs[] = $imagePdfPath;
                } else {
                    $unsupportedAttachments[] = $attachment->filename;
                }
            } else {
                // Track unsupported files
                $unsupportedAttachments[] = $attachment->filename;
            }
        }

        // If there are unsupported attachments, add a summary page
        if (!empty($unsupportedAttachments)) {
            $summaryPdfPath = $this->generateSummaryPage($unsupportedAttachments);
            $allPdfs[] = $summaryPdfPath;
        }

        // Merge all PDFs
        if (count($allPdfs) > 1) {
            return $this->mergePdfs($allPdfs);
        }

        return $mainPdfPath;
    }

    /**
     * Generate the main document PDF.
     */
    protected function generateMainPdf()
    {
        $document = $this->prepareDocument();
        $currency_style = true;
        $type = $this->document->type;

        $view = view($document->template_path, compact('document', 'currency_style'))->render();
        $html = mb_convert_encoding($view, 'HTML-ENTITIES', 'UTF-8');

        $pdf = Pdf::loadHTML($html);

        $filename = 'document-' . $this->document->id . '-main.pdf';
        $path = storage_path('app/temp/' . $filename);

        // Ensure temp directory exists
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $pdf->save($path);

        return $path;
    }

    /**
     * Prepare the document with necessary relations.
     */
    protected function prepareDocument()
    {
        $this->document->load(['items', 'totals', 'contact', 'category', 'currency']);

        return $this->document;
    }

    /**
     * Get the file path for an attachment.
     */
    protected function getAttachmentPath(Media $attachment)
    {
        $diskPath = $attachment->getDiskPath();

        // If it's a local file, return the full path
        if (file_exists($diskPath)) {
            return $diskPath;
        }

        // Download from storage to temp
        $tempPath = storage_path('app/temp/' . $attachment->filename);

        if ($attachment->fileExists()) {
            $contents = $attachment->contents();
            file_put_contents($tempPath, $contents);
            return $tempPath;
        }

        return null;
    }

    /**
     * Convert an image attachment to PDF.
     */
    protected function convertImageToPdf(Media $attachment)
    {
        try {
            $imagePath = $this->getAttachmentPath($attachment);

            if (!$imagePath || !file_exists($imagePath)) {
                return null;
            }

            // Create a PDF with the image
            $html = '<html><body style="margin:0;padding:0;"><img src="' . $imagePath . '" style="max-width:100%;max-height:100%;margin:auto;display:block;" /></body></html>';

            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('a4', 'portrait');

            $filename = 'attachment-' . $attachment->id . '.pdf';
            $tempPath = storage_path('app/temp/' . $filename);

            $pdf->save($tempPath);

            return $tempPath;
        } catch (\Exception $e) {
            report($e);
            return null;
        }
    }

    /**
     * Generate a summary page for unsupported attachments.
     */
    protected function generateSummaryPage(array $unsupportedFiles)
    {
        $fileList = implode('</li><li>', array_map('htmlspecialchars', $unsupportedFiles));

        $html = '
        <html>
        <head>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 40px;
                    color: #333;
                }
                h2 {
                    color: #555;
                    border-bottom: 2px solid #ddd;
                    padding-bottom: 10px;
                }
                ul {
                    margin-top: 20px;
                }
                li {
                    padding: 8px 0;
                    border-bottom: 1px solid #eee;
                }
                .note {
                    margin-top: 30px;
                    padding: 15px;
                    background: #f9f9f9;
                    border-left: 4px solid #666;
                }
            </style>
        </head>
        <body>
            <h2>' . trans('documents.attachments_summary') . '</h2>
            <p>' . trans('documents.attachments_not_included') . '</p>
            <ul>
                <li>' . $fileList . '</li>
            </ul>
            <div class="note">
                <strong>' . trans('general.note') . ':</strong> 
                ' . trans('documents.attachments_summary_note') . '
            </div>
        </body>
        </html>';

        $pdf = Pdf::loadHTML($html);

        $filename = 'summary-' . $this->document->id . '.pdf';
        $tempPath = storage_path('app/temp/' . $filename);

        $pdf->save($tempPath);

        return $tempPath;
    }

    /**
     * Merge multiple PDFs into one.
     */
    protected function mergePdfs(array $pdfPaths)
    {
        // Use FPDI for PDF merging if available
        if (class_exists('\setasign\Fpdi\Fpdi')) {
            return $this->mergeWithFpdi($pdfPaths);
        }

        // Fallback: return just the main PDF if merging not available
        return $pdfPaths[0];
    }

    /**
     * Merge PDFs using FPDI.
     */
    protected function mergeWithFpdi(array $pdfPaths)
    {
        try {
            $pdf = new \setasign\Fpdi\Fpdi();

            foreach ($pdfPaths as $pdfPath) {
                if (!file_exists($pdfPath)) {
                    continue;
                }

                $pageCount = $pdf->setSourceFile($pdfPath);

                for ($i = 1; $i <= $pageCount; $i++) {
                    $templateId = $pdf->importPage($i);
                    $size = $pdf->getTemplateSize($templateId);

                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($templateId);
                }
            }

            $outputFilename = 'merged-' . $this->document->id . '-' . time() . '.pdf';
            $outputPath = storage_path('app/temp/' . $outputFilename);

            $pdf->Output($outputPath, 'F');

            // Clean up temp files
            foreach ($pdfPaths as $pdfPath) {
                if (strpos($pdfPath, storage_path('app/temp/')) === 0) {
                    @unlink($pdfPath);
                }
            }

            return $outputPath;
        } catch (\Exception $e) {
            report($e);
            return $pdfPaths[0]; // Fall back to main PDF
        }
    }
}

