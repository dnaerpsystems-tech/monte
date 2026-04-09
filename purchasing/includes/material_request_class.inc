<?php
/**********************************************************************
 * Material Request Module
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

class material_request_line
{
    public $stock_id;
    public $description;
    public $quantity;
    public $unit;
    public $remarks;

    function __construct($stock_id = '', $qty = 0, $description = '', $unit = '', $remarks = '')
    {
        $this->stock_id = $stock_id;
        $this->description = $description;
        $this->quantity = $qty;
        $this->unit = $unit;
        $this->remarks = $remarks;
    }
}

class material_request
{
    public $request_id;
    public $reference;
    public $from_loc;
    public $to_loc;
    public $request_date;
    public $required_date;
    public $priority;
    public $status;
    public $requested_by;
    public $approved_by;
    public $approved_date;
    public $rejected_by;
    public $rejected_date;
    public $rejection_reason;
    public $memo;
    public $line_items;
    public $lines_on_order;

    const STATUS_DRAFT = 0;
    const STATUS_SUBMITTED = 1;
    const STATUS_PENDING_APPROVAL = 2;
    const STATUS_APPROVED = 3;
    const STATUS_PARTIALLY_FULFILLED = 4;
    const STATUS_COMPLETED = 5;
    const STATUS_REJECTED = 6;

    const PRIORITY_NORMAL = 1;
    const PRIORITY_URGENT = 2;
    const PRIORITY_CRITICAL = 3;

    function __construct()
    {
        $this->clear_items();
        $this->request_id = 0;
        $this->reference = '';
        $this->from_loc = '';
        $this->to_loc = '';
        $this->request_date = Today();
        $this->required_date = '';
        $this->priority = self::PRIORITY_NORMAL;
        $this->status = self::STATUS_DRAFT;
        $this->requested_by = $_SESSION['wa_current_user']->user;
        $this->approved_by = null;
        $this->approved_date = null;
        $this->rejected_by = null;
        $this->rejected_date = null;
        $this->rejection_reason = '';
        $this->memo = '';
    }

    function clear_items()
    {
        $this->line_items = array();
        $this->lines_on_order = 0;
    }

    function add_to_cart($line_no, $stock_id, $qty, $description = '', $unit = '', $remarks = '')
    {
        if (isset($stock_id) && $stock_id != '' && isset($qty) && $qty > 0) {
            if (empty($description) || empty($unit)) {
                $item = get_item($stock_id);
                if ($item) {
                    if (empty($description)) $description = $item['description'];
                    if (empty($unit)) $unit = $item['units'];
                }
            }
            $this->line_items[$line_no] = new material_request_line($stock_id, $qty, $description, $unit, $remarks);
            $this->lines_on_order++;
            return true;
        }
        return false;
    }

    function update_cart_item($line_no, $qty, $remarks = '')
    {
        if (isset($this->line_items[$line_no]) && $qty > 0) {
            $this->line_items[$line_no]->quantity = $qty;
            $this->line_items[$line_no]->remarks = $remarks;
            return true;
        }
        return false;
    }

    function remove_from_cart($line_no)
    {
        if (isset($this->line_items[$line_no])) {
            unset($this->line_items[$line_no]);
            $this->lines_on_order--;
            return true;
        }
        return false;
    }

    function has_items() { return count($this->line_items) > 0; }
    function count_items() { return count($this->line_items); }

    function total_quantity()
    {
        $total = 0;
        foreach ($this->line_items as $line) $total += $line->quantity;
        return $total;
    }

    function find_cart_item($stock_id)
    {
        foreach ($this->line_items as $line_no => $line) {
            if ($line->stock_id == $stock_id) return $line_no;
        }
        return false;
    }

    function validate()
    {
        $errors = array();
        if (empty($this->from_loc)) $errors[] = _("From Location is required.");
        if (empty($this->to_loc)) $errors[] = _("To Location is required.");
        if ($this->from_loc == $this->to_loc && !empty($this->from_loc))
            $errors[] = _("From Location and To Location must be different.");
        if (!$this->has_items()) $errors[] = _("At least one item is required.");
        foreach ($this->line_items as $line) {
            if ($line->quantity <= 0)
                $errors[] = sprintf(_("Quantity for item %s must be greater than zero."), $line->stock_id);
        }
        return $errors;
    }

    static function get_status_label($status)
    {
        $labels = array(
            self::STATUS_DRAFT => _("Draft"),
            self::STATUS_SUBMITTED => _("Submitted"),
            self::STATUS_PENDING_APPROVAL => _("Pending Approval"),
            self::STATUS_APPROVED => _("Approved"),
            self::STATUS_PARTIALLY_FULFILLED => _("Partially Fulfilled"),
            self::STATUS_COMPLETED => _("Completed"),
            self::STATUS_REJECTED => _("Rejected")
        );
        return isset($labels[$status]) ? $labels[$status] : _("Unknown");
    }

    static function get_status_class($status)
    {
        $classes = array(
            self::STATUS_DRAFT => 'status-draft',
            self::STATUS_SUBMITTED => 'status-submitted',
            self::STATUS_PENDING_APPROVAL => 'status-pending',
            self::STATUS_APPROVED => 'status-approved',
            self::STATUS_PARTIALLY_FULFILLED => 'status-partial',
            self::STATUS_COMPLETED => 'status-completed',
            self::STATUS_REJECTED => 'status-rejected'
        );
        return isset($classes[$status]) ? $classes[$status] : 'status-unknown';
    }

    static function get_priority_label($priority)
    {
        $labels = array(
            self::PRIORITY_NORMAL => _("Normal"),
            self::PRIORITY_URGENT => _("Urgent"),
            self::PRIORITY_CRITICAL => _("Critical")
        );
        return isset($labels[$priority]) ? $labels[$priority] : _("Normal");
    }

    static function get_priority_class($priority)
    {
        $classes = array(
            self::PRIORITY_NORMAL => 'priority-normal',
            self::PRIORITY_URGENT => 'priority-urgent',
            self::PRIORITY_CRITICAL => 'priority-critical'
        );
        return isset($classes[$priority]) ? $classes[$priority] : 'priority-normal';
    }

    function can_edit() { return $this->status == self::STATUS_DRAFT; }
    function can_delete() { return $this->status == self::STATUS_DRAFT; }
    function can_submit() { return $this->status == self::STATUS_DRAFT && $this->has_items(); }
    function can_approve() { return $this->status == self::STATUS_SUBMITTED || $this->status == self::STATUS_PENDING_APPROVAL; }
    function can_reject() { return $this->status == self::STATUS_SUBMITTED || $this->status == self::STATUS_PENDING_APPROVAL; }
    function can_process() { return $this->status == self::STATUS_APPROVED || $this->status == self::STATUS_PARTIALLY_FULFILLED; }
    function is_complete() { return $this->status == self::STATUS_COMPLETED; }
    function is_rejected() { return $this->status == self::STATUS_REJECTED; }
}
