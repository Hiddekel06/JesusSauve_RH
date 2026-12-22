<?php

namespace App\Exports;

use App\Models\Site;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Modèle Excel d'import des membres.
 * L'onglet 1 « Membres » est le seul lu à l'import ; ses en-têtes correspondent à MembersImport
 * (prenom, nom, email, telephone, genre, site — accents et majuscules sont ignorés).
 */
class MembersImportTemplate
{
    private const GREEN = '1A3D2E';
    private const GREEN_LIGHT = 'F1F6F3';
    private const GRAY_LINE = 'E4E4E7';
    private const GRAY_TEXT = '71717A';
    private const ROWS = 500;

    private const COLUMNS = [
        // en-tête, largeur, obligatoire, aide
        ['Prénom', 22, true, 'Prénom du membre.'],
        ['Nom', 22, true, 'Nom de famille du membre.'],
        ['Email', 32, false, 'Facultatif. Une adresse par membre.'],
        ['Téléphone', 20, false, 'Facultatif. Avec l\'indicatif, ex. +221 77 123 45 67.'],
        ['Genre', 13, false, 'Homme ou Femme (liste déroulante). Homme par défaut.'],
        ['Site', 28, true, 'Site de rattachement (liste déroulante). Doit correspondre exactement à un site existant.'],
    ];

    public function __construct(private User $user)
    {
    }

    public function build(): Spreadsheet
    {
        $sites = $this->user->limitSites(Site::query())->orderByDesc('is_headquarters')->orderBy('name')->pluck('name');

        $book = new Spreadsheet();
        $book->getProperties()
            ->setCreator('Jésus Sauve RH')
            ->setTitle('Modèle d\'import des membres')
            ->setDescription('Remplir l\'onglet « Membres » puis l\'importer dans Jésus Sauve RH.');
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $lists = $this->buildLists($book, $sites->all());
        $this->buildMembersSheet($book->getActiveSheet(), $sites->count());
        $this->buildGuideSheet($book->createSheet(1), $sites->all());

        $book->setActiveSheetIndex(0);
        $lists->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);

        return $book;
    }

    private function buildMembersSheet(Worksheet $sheet, int $siteCount): void
    {
        $sheet->setTitle('Membres');
        $sheet->getTabColor()->setRGB(self::GREEN);
        $sheet->setShowGridlines(false);
        $lastCol = chr(ord('A') + count(self::COLUMNS) - 1);

        foreach (self::COLUMNS as $i => [$title, $width, $required, $help]) {
            $col = chr(ord('A') + $i);
            $sheet->setCellValue("{$col}1", $title);
            $sheet->getColumnDimension($col)->setWidth($width);

            $comment = $sheet->getComment("{$col}1");
            $comment->getText()->createTextRun(($required ? 'Obligatoire. ' : '').$help);
            $comment->setWidth('220pt')->setHeight('60pt');
        }

        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        // Zone de saisie : lignes fines, téléphone en texte (garde le + et les 0 du début).
        $range = "A2:{$lastCol}".(self::ROWS + 1);
        $sheet->getStyle($range)->applyFromArray([
            'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRAY_LINE]],
                          'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRAY_LINE]]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getStyle('D2:D'.(self::ROWS + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        for ($r = 2; $r <= self::ROWS + 1; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(20);
        }

        $this->dropdown($sheet, 'E2:E'.(self::ROWS + 1), '"Homme,Femme"', 'Genre', 'Choisissez Homme ou Femme.');
        if ($siteCount > 0) {
            $this->dropdown($sheet, 'F2:F'.(self::ROWS + 1), 'Listes!$A$1:$A$'.$siteCount, 'Site', 'Choisissez un site dans la liste.');
        }

        $sheet->freezePane('A2');
        $sheet->setSelectedCell('A2');
    }

    private function buildGuideSheet(Worksheet $sheet, array $sites): void
    {
        $sheet->setTitle('Mode d\'emploi');
        $sheet->setShowGridlines(false);
        $sheet->getColumnDimension('A')->setWidth(3);
        $sheet->getColumnDimension('B')->setWidth(22);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(30);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(12);
        $sheet->getColumnDimension('G')->setWidth(24);

        // Bandeau avec le logo.
        $sheet->getRowDimension(1)->setRowHeight(70);
        $sheet->getStyle('A1:H1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREEN);
        $logo = public_path('images/LogoJS.png');
        if (is_file($logo)) {
            $drawing = new Drawing();
            $drawing->setPath($logo)->setHeight(80)->setCoordinates('B1')->setOffsetX(4)->setOffsetY(6);
            $drawing->setWorksheet($sheet);
        }
        $sheet->setCellValue('C1', 'Import des membres');
        $sheet->getStyle('C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 20, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $row = 3;
        $sheet->setCellValue("B{$row}", 'Comment remplir ce fichier');
        $sheet->getStyle("B{$row}")->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::GREEN);
        $row += 2;

        $steps = [
            'Remplissez l\'onglet « Membres » : une ligne par personne, à partir de la ligne 2.',
            'Ne modifiez pas la première ligne (les titres des colonnes) ni le nom des onglets.',
            'Prénom, Nom et Site sont obligatoires ; une ligne sans site reconnu ne sera pas importée.',
            'Pour le Genre et le Site, utilisez les listes déroulantes.',
            'Dans Jésus Sauve RH : Membres → Importer → choisissez ce fichier.',
            'Vérifiez l\'aperçu puis confirmez : rien n\'est enregistré avant votre confirmation.',
            'Les membres importés reçoivent le rôle « Membre » et le mot de passe provisoire « password ».',
        ];
        foreach ($steps as $i => $step) {
            $sheet->setCellValue("B{$row}", $i + 1);
            $sheet->mergeCells("C{$row}:H{$row}");
            $sheet->setCellValue("C{$row}", $step);
            $sheet->getStyle("B{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => self::GREEN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'indent' => 1],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        $row += 1;
        $sheet->setCellValue("B{$row}", 'Exemple');
        $sheet->getStyle("B{$row}")->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::GREEN);
        $row += 2;
        $headerRow = $row;
        foreach (self::COLUMNS as $i => [$title]) {
            $sheet->setCellValue(chr(ord('B') + $i).$row, $title);
        }
        $example = [
            ['Aminata', 'Diop', 'aminata.diop@exemple.org', '+221 77 123 45 67', 'Femme', $sites[0] ?? 'Nom du site'],
            ['Moussa', 'Ndiaye', '', '+221 78 765 43 21', 'Homme', $sites[0] ?? 'Nom du site'],
        ];
        foreach ($example as $line) {
            $row++;
            foreach ($line as $i => $value) {
                $sheet->setCellValueExplicit(chr(ord('B') + $i).$row, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $sheet->getStyle("B{$headerRow}:G{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN]],
        ]);
        $sheet->getStyle('B'.($headerRow + 1).":G{$row}")->applyFromArray([
            'font' => ['color' => ['rgb' => '3F3F46']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREEN_LIGHT]],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GRAY_LINE]]],
        ]);
        foreach (range($headerRow, $row) as $r) {
            $sheet->getRowDimension($r)->setRowHeight(22);
        }
        $sheet->getStyle("B{$headerRow}:G{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $row += 2;
        $sheet->setCellValue("B{$row}", 'Sites disponibles');
        $sheet->getStyle("B{$row}")->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::GREEN);
        $row++;
        foreach ($sites ?: ['Aucun site accessible'] as $site) {
            $row++;
            $sheet->setCellValue("C{$row}", '•  '.$site);
        }

        $row += 2;
        $sheet->setCellValue("B{$row}", 'Modèle téléchargé le '.now()->locale('fr')->isoFormat('D MMMM YYYY').' depuis Jésus Sauve RH.');
        $sheet->getStyle("B{$row}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::GRAY_TEXT);
    }

    private function buildLists(Spreadsheet $book, array $sites): Worksheet
    {
        $lists = $book->createSheet();
        $lists->setTitle('Listes');
        foreach ($sites as $i => $site) {
            $lists->setCellValueExplicit('A'.($i + 1), $site, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        return $lists;
    }

    private function dropdown(Worksheet $sheet, string $range, string $formula, string $title, string $prompt): void
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowInputMessage(true)
            ->setShowErrorMessage(true)
            ->setPromptTitle($title)->setPrompt($prompt)
            ->setErrorTitle($title)->setError('Valeur non reconnue : choisissez dans la liste.')
            ->setFormula1($formula);
        $sheet->setDataValidation($range, $validation);
    }
}
