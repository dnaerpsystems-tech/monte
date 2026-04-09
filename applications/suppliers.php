<?php

/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
class suppliers_app extends application
{
    function __construct()
    {
        parent::__construct("AP", _($this->help_context = "&Purchases"));

        $this->add_module(_("Transactions"));
        $this->add_lapp_function(0, _("Material &Request"),
            "purchasing/material_request.php?NewRequest=1", 'SA_MATERIALREQUEST', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("Purchase &Order Entry"),
            "purchasing/po_entry_items.php?NewOrder=Yes", 'SA_PURCHASEORDER', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("&Outstanding Purchase Orders Maintenance"),
            "purchasing/inquiry/po_search.php?", 'SA_GRN', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("Direct &GRN"),
            "purchasing/po_entry_items.php?NewGRN=Yes", 'SA_GRN', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("Direct Supplier &Invoice"),
            "purchasing/po_entry_items.php?NewInvoice=Yes", 'SA_SUPPLIERINVOICE', MENU_TRANSACTION);

        $this->add_rapp_function(0, _("&Payments to Suppliers"),
            "purchasing/supplier_payment.php?", 'SA_SUPPLIERPAYMNT', MENU_TRANSACTION);
        $this->add_rapp_function(0, "", "");
        $this->add_rapp_function(0, _("Supplier &Invoices"),
            "purchasing/supplier_invoice.php?New=1", 'SA_SUPPLIERINVOICE', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("Supplier &Credit Notes"),
            "purchasing/supplier_credit.php?New=1", 'SA_SUPPLIERCREDIT', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("&Allocate Supplier Payments or Credit Notes"),
            "purchasing/allocations/supplier_allocation_main.php?", 'SA_SUPPLIERALLOC', MENU_TRANSACTION);

        $this->add_module(_("Inquiries and Reports"));
        $this->add_lapp_function(1, _("Purchase Orders &Inquiry"),
            "purchasing/inquiry/po_search_completed.php?", 'SA_SUPPTRANSVIEW', MENU_INQUIRY);
        $this->add_lapp_function(1, _("Supplier Transaction &Inquiry"),
            "purchasing/inquiry/supplier_inquiry.php?", 'SA_SUPPTRANSVIEW', MENU_INQUIRY);
        $this->add_lapp_function(1, _("Supplier Allocation &Inquiry"),
            "purchasing/inquiry/supplier_allocation_inquiry.php?", 'SA_SUPPLIERALLOC', MENU_INQUIRY);
        $this->add_lapp_function(1, _('Supplier Drafts Inquiry'), 'purchasing/inquiry/supplier_approval_inquiry.php?', 'SA_APPROVAL', MENU_INQUIRY);
        $this->add_lapp_function(1, _("Material Request Inquiry"),
            "purchasing/inquiry/material_request_inquiry.php?", 'SA_MATERIALREQUEST_VIEW', MENU_INQUIRY);


        $this->add_rapp_function(1, _("Supplier and Purchasing &Reports"),
            "reporting/reports_main.php?Class=1", 'SA_SUPPTRANSVIEW', MENU_REPORT);

        $this->add_module(_("Maintenance"));
        $this->add_lapp_function(2, _("&Suppliers"),
            "purchasing/manage/suppliers.php?", 'SA_SUPPLIER', MENU_ENTRY);
        $this->add_rapp_function(2, _('Import/Export Suppliers'), 'purchasing/manage/import_export_suppliers.php', 'SA_CSVPURCHASE', MENU_MAINTENANCE);


        $this->add_extensions();
    }
}


