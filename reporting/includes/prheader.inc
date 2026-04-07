<?php
global $SysPrefs, $path_to_root, $wo_types_array;

/**********************************************************************
 * Copyright (C)
 ***********************************************************************/

$this->headers = array(_("Item Code"), _("Item Description"), _("Memo"),
    _("Sales Order"), _("Quantity"));
$this->row = $this->pageHeight - $this->topMargin;
$upper = $this->row - 2 * $this->lineHeight;
$lower = $this->bottomMargin + 8 * $this->lineHeight;
$iline1 = $upper - 7.5 * $this->lineHeight;
$iline2 = $iline1 - 8 * $this->lineHeight;
$iline3 = $iline2 - 1.5 * $this->lineHeight;
$iline4 = $iline3 - 1.5 * $this->lineHeight;
$iline5 = $iline4 - 3 * $this->lineHeight;
$iline6 = $iline5 - 1.5 * $this->lineHeight;
$iline7 = $lower;
$right = $this->pageWidth - $this->rightMargin;
$width = ($right - $this->leftMargin) / 5;
$icol = $this->pageWidth / 2;
$ccol = $this->cols[0] + 4;
$c2col = $ccol + 60;
$ccol2 = $icol / 2;
$mcol = $icol + 8;
$mcol2 = $this->pageWidth - $ccol2;
$cols = count($this->cols);
$this->SetDrawColor(205, 205, 205);
$this->Line($iline1, 3);
$this->SetDrawColor(128, 128, 128);
$this->Line($iline1);
$this->rectangle($this->leftMargin, $iline2, $right - $this->leftMargin, $iline2 - $iline3, "F", null, array(222, 231, 236));
$this->Line($iline2);
$this->Line($iline3);
$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));
$this->Line($iline5);
$this->Line($iline6);
$this->Line($iline7);
$this->LineTo($this->leftMargin, $iline2, $this->leftMargin, $iline4 - 15);
$this->LineTo($c2col + 60, $iline2, $c2col + 60, $iline4 - 15);
$this->LineTo($mcol - 10, $iline2, $mcol - 10, $iline4 - 15);
$this->LineTo($mcol2 - 10, $iline2, $mcol2 - 10, $iline4 - 15);
$this->LineTo($right, $iline2, $right, $iline4 - 15);

$col = $this->leftMargin;


$this->LineTo($this->leftMargin, $iline5, $this->leftMargin, $iline7);
if ($this->l['a_meta_dir'] == 'rtl') // avoid line overwrite in rtl language
    $this->LineTo($this->cols[$cols - 2], $iline5, $this->cols[$cols - 1], $iline7);
else
    $this->LineTo($this->cols[$cols - 2] + 4, $iline5, $this->cols[$cols - 2] + 4, $iline7);
$this->LineTo($right, $iline5, $right, $iline7);
//
//// Company Logo
$logo = company_path() . "/images/" . $this->company['coy_logo'];
if ($this->company['coy_logo'] != '' && file_exists($logo)) {
    $this->NewLine();
    $this->AddImage($logo, $ccol, $this->row, 0, 40);
}
$this->NewLine();
$this->fontSize += 4;
$this->Font('bold');
$this->Text($ccol, $this->company['coy_name'], $icol);
$this->Font();
$this->fontSize -= 4;
// Document title
$this->SetTextColor(190, 190, 190);
$this->fontSize += 10;
$this->Font('bold');
$this->TextWrap($mcol, $this->row, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
$this->Font();
$this->fontSize -= 10;
$this->NewLine();
$this->SetTextColor(0, 0, 0);
$adrline = $this->row;
//// Company data
$this->TextWrapLines($ccol, $icol, $this->company['postal_address']);
$this->Font('italic');
if (@$this->company['phone']) {
    $this->Text($ccol, _("Phone"), $c2col);
    $this->Text($c2col, $this->company['phone'], $mcol);
    $this->NewLine();
}
if (@$this->company['fax']) {
    $this->Text($ccol, _("Fax"), $c2col);
    $this->Text($c2col, $this->company['fax'], $mcol);
    $this->NewLine();
}
if (@$this->company['email']) {
    $this->Text($ccol, _("Email"), $c2col);

    $url = "mailto:" . $this->company['email'];
    $this->SetTextColor(0, 0, 255);
    $this->Text($c2col, $this->company['email'], $mcol);
    $this->SetTextColor(0, 0, 0);
    $this->addLink($url, $c2col, $this->row, $mcol, $this->row + $this->lineHeight);

    $this->NewLine();
}
if (@$this->company['gst_no']) {
    $this->Text($ccol, _("Our VAT No."), $c2col);
    $this->Text($c2col, $this->company['gst_no'], $mcol);
    $this->NewLine();
}
if (@$this->formData['domicile']) {
    $this->Text($ccol, _("Domicile"), $c2col);
    $this->Text($c2col, $this->company['domicile'], $mcol);
    $this->NewLine();
}
$this->Font();
$this->row = $adrline;
$this->NewLine(3);
$this->Text($mcol + 100, _("Date"));
$this->Text($mcol + 180, sql2date($this->formData['tran_date']));
//
$this->NewLine();
$this->Text($mcol + 100, ("Production Plan No"));
$this->Text($mcol + 190, $this->formData['trans_id']);
$this->NewLine(2);
//
if ($this->pageNumber > 1)
    $this->Text($mcol + 180, _("Page") . ' ' . $this->pageNumber);
$this->row = $iline1 - $this->lineHeight;
$this->fontSize -= 4;

$Addr1 = array(
    'title' => _("Charge To"),
    'name' => @$this->formData['location_name'],
    'address' => @$this->formData['br_address'] ? $this->formData['br_address'] : @$this->formData['address']
);
$Addr2 = array(
    'title' => _("Delivered To"),
    'name' => @$this->company['coy_name'],
    'address' => @$this->company['postal_address']
);

$this->Text($ccol, $Addr1['title'], $icol);
$this->Text($mcol, $Addr2['title']);
$this->fontSize += 4;
$temp = $this->row = $this->row - $this->lineHeight - 5;
$this->Text($ccol, $Addr1['name'], $icol);
$this->NewLine();
$this->TextWrapLines($ccol, $icol - $ccol, $Addr1['address']);
$this->row = $temp;
$this->Text($mcol, $Addr2['name']);
$this->NewLine();
$this->TextWrapLines($mcol, $this->rightMargin - $mcol, $Addr2['address'], 'left', 0, 0, NULL, 1);
$col = $this->leftMargin;

$this->row = $iline2 - $this->lineHeight - 1;
$this->TextWrap($col + 10, $this->row, $width + 20, _("Production Reference"), 'C');
$this->TextWrap($c2col + 60, $this->row, $width + 20, _("Location"), 'C');
$this->TextWrap($mcol, $this->row, $width + 20, _("Type"), 'C');
$this->TextWrap($mcol2, $this->row, $width + 20, _("Order Date"), 'C');
$this->row = $iline3 - $this->lineHeight - 1;
$this->TextWrap($col + 10, $this->row, $width + 20, $this->formData['reference'], 'C');
$c_row = $this->row;
$this->TextWrapLines($c2col + 65, $width + 15, $this->formData['location_name'], 'left', 0, 0, NULL, 1);
$this->Line($iline4 - 15);

$this->row = $c_row;
//$this->TextWrap($c2col + 90, $this->row, $width + 20, $this->formData['location_name'], 'C');
$this->TextWrap($mcol, $this->row, $width + 20, $wo_types_array[$this->formData["type"]], 'C');
$this->TextWrap($mcol2, $this->row, $width + 20, sql2date($this->formData['tran_date']), 'C');
$this->row = $iline5 - $this->lineHeight - 1;
$this->Font('bold');
$count = count($this->headers);
$this->cols[$count] = $right - 3;
for ($i = 0; $i < $count; $i++)
    $this->TextCol($i, $i + 1, $this->headers[$i], -2);
$this->Font();

$this->Font('italic');
$this->row = $iline6 - $this->lineHeight;


$this->Font();
$temp = $iline5 - $this->lineHeight - 16;

