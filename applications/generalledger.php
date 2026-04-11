<?php

/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
class general_ledger_app extends application
{
    function __construct()
    {
        parent::__construct("GL", _($this->help_context = "&Accounts"));

        $this->add_module(_("Transactions"));
        $this->add_lapp_function(0, _("&Payments"),
            "gl/gl_bank.php?NewPayment=Yes", 'SA_PAYMENT', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("&Deposits"),
            "gl/gl_bank.php?NewDeposit=Yes", 'SA_DEPOSIT', MENU_TRANSACTION);
        $this->add_lapp_function(0, _("Bank Account &Transfers"),
            "gl/bank_transfer.php?", 'SA_BANKTRANSFER', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("&Journal Entry"),
            "gl/gl_journal.php?NewJournal=Yes", 'SA_JOURNALENTRY', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("&Budget Entry"),
            "gl/gl_budget.php?", 'SA_BUDGETENTRY', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("&Reconcile Bank Account"),
            "gl/bank_account_reconcile.php?", 'SA_RECONCILE', MENU_TRANSACTION);
        $this->add_rapp_function(0, _("Revenue / &Costs Accruals"),
            "gl/accruals.php?", 'SA_ACCRUALS', MENU_TRANSACTION);

        $this->add_module(_("Inquiries and Reports"));
        $this->add_lapp_function(1, _("&Journal Inquiry"),
            "gl/inquiry/journal_inquiry.php?", 'SA_GLANALYTIC', MENU_INQUIRY);
        $this->add_lapp_function(1, _("GL &Inquiry"),
            "gl/inquiry/gl_account_inquiry.php?", 'SA_GLTRANSVIEW', MENU_INQUIRY);
        $this->add_lapp_function(1, _("Bank Account &Inquiry"),
            "gl/inquiry/bank_inquiry.php?", 'SA_BANKTRANSVIEW', MENU_INQUIRY);
        $this->add_lapp_function(1, _("Ta&x Inquiry"),
            "gl/inquiry/tax_inquiry.php?", 'SA_TAXREP', MENU_INQUIRY);
        $this->add_lapp_function(1, _('GL Transaction Drafts Inquiry'), 'gl/inquiry/gl_approval_inquiry.php?', 'SA_APPROVAL', MENU_INQUIRY);


        $this->add_rapp_function(1, _("Trial &Balance"),
            "gl/inquiry/gl_trial_balance.php?", 'SA_GLANALYTIC', MENU_INQUIRY);
        $this->add_rapp_function(1, _("Balance &Sheet Drilldown"),
            "gl/inquiry/balance_sheet.php?", 'SA_GLANALYTIC', MENU_INQUIRY);
        $this->add_rapp_function(1, _("&Profit and Loss Drilldown"),
            "gl/inquiry/profit_loss.php?", 'SA_GLANALYTIC', MENU_INQUIRY);
        $this->add_rapp_function(1, _("Banking &Reports"),
            "reporting/reports_main.php?Class=5", 'SA_BANKREP', MENU_REPORT);
        $this->add_rapp_function(1, _("General Ledger &Reports"),
            "reporting/reports_main.php?Class=6", 'SA_GLREP', MENU_REPORT);

        $this->add_module(_("Maintenance"));
        $this->add_lapp_function(2, _("Bank &Accounts"),
            "gl/manage/bank_accounts.php?", 'SA_BANKACCOUNT', MENU_MAINTENANCE);
        $this->add_lapp_function(2, _("&Quick Entries"),
            "gl/manage/gl_quick_entries.php?", 'SA_QUICKENTRY', MENU_MAINTENANCE);
        $this->add_lapp_function(2, _("Account &Tags"),
            "admin/tags.php?type=account", 'SA_GLACCOUNTTAGS', MENU_MAINTENANCE);
        $this->add_lapp_function(2, "", "");
        $this->add_lapp_function(2, _("&Currencies"),
            "gl/manage/currencies.php?", 'SA_CURRENCY', MENU_MAINTENANCE);
        $this->add_lapp_function(2, _("&Exchange Rates"),
            "gl/manage/exchange_rates.php?", 'SA_EXCHANGERATE', MENU_MAINTENANCE);

        $this->add_rapp_function(2, _("&GL Accounts"),
            "gl/manage/gl_accounts.php?", 'SA_GLACCOUNT', MENU_ENTRY);
        $this->add_rapp_function(2, _('Import/Export Chart of Accounts'), 'gl/manage/import_export_coa.php', 'SA_CSVGL', MENU_MAINTENANCE);

        $this->add_rapp_function(2, _("GL Account &Groups"),
            "gl/manage/gl_account_types.php?", 'SA_GLACCOUNTGROUP', MENU_MAINTENANCE);
        $this->add_rapp_function(2, _("GL Account &Classes"),
            "gl/manage/gl_account_classes.php?", 'SA_GLACCOUNTCLASS', MENU_MAINTENANCE);
        $this->add_rapp_function(2, _("&Closing GL Transactions"),
            "gl/manage/close_period.php?", 'SA_GLCLOSE', MENU_MAINTENANCE);
        $this->add_rapp_function(2, _("&Revaluation of Currency Accounts"),
            "gl/manage/revaluate_currencies.php?", 'SA_EXCHANGERATE', MENU_MAINTENANCE);

        // Petty Cash Management Module
        $this->add_module(_("Petty Cash"));
        $this->add_lapp_function(3, _("Petty Cash &Setup"),
            "gl/pettycash/pc_setup.php?", 'SA_PETTYCASH_SETUP', MENU_MAINTENANCE);
        $this->add_lapp_function(3, _("Petty Cash &Issuance"),
            "gl/pettycash/pc_issuance.php?NewIssuance=1", 'SA_PETTYCASH_ISSUANCE', MENU_TRANSACTION);
        $this->add_lapp_function(3, _("&Expense Entry"),
            "gl/pettycash/pc_expense_entry.php?NewExpense=1", 'SA_PETTYCASH_EXPENSE', MENU_TRANSACTION);
        $this->add_rapp_function(3, _("&Balance Inquiry"),
            "gl/pettycash/inquiry/pc_balance_inquiry.php?", 'SA_PETTYCASH_VIEW', MENU_INQUIRY);
        $this->add_rapp_function(3, _("E&xpense Inquiry"),
            "gl/pettycash/inquiry/pc_expense_inquiry.php?", 'SA_PETTYCASH_VIEW', MENU_INQUIRY);
        $this->add_rapp_function(3, _("&Pending Approvals"),
            "gl/pettycash/inquiry/pc_approval_inquiry.php?", 'SA_PETTYCASH_APPROVE', MENU_INQUIRY);
        $this->add_rapp_function(3, _("Petty Cash &Reports"),
            "reporting/reports_main.php?Class=9", 'SA_PETTYCASH_REPORT', MENU_REPORT);

        $this->add_extensions();
    }
}
