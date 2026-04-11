# Petty Cash Module - Todos

## Completed
- [x] Fix branch selection AJAX issue - session was being reset on every AJAX call because `NewExpense=1` was in URL
- [x] Fix balance not updating when branch changes - added proper AJAX activation for balance span
- [x] Fix balance still not updating on change - multiple issues fixed:
  - Changed AJAX handler to always activate balance span when loc_code is posted
  - Use `get_post('loc_code')` directly in balance display for immediate value
  - Added "-- Select Branch --" placeholder to dropdown for better UX

## Bug Fixes Applied (April 2026)
### Issue: Branch dropdown resets to old value and balance not updating
**Root Cause:**
- The session initialization code was checking `isset($_GET['NewExpense'])` without excluding AJAX requests
- When user changes branch, AJAX posts back but URL still contains `NewExpense=1`
- This caused the session to be reset, reverting `loc_code` to empty

**Solution:**
1. Added `$is_ajax_request` check to prevent session reset during AJAX calls
2. Added proper AJAX handling for branch change to update session `loc_code`
3. Added `$Ajax->activate('pc_balance_value')` to refresh balance display
4. Wrapped balance display in span with id for AJAX updates

### Issue: Balance still showing "Select a branch" after selecting branch
**Root Cause:**
- AJAX handler only activated balance span when loc_code changed from session
- First selection from empty could be missed
- Balance display was using session value instead of POST value

**Solution:**
1. Changed AJAX handler to ALWAYS activate balance span on any loc_code POST
2. Changed balance display to use `get_post('loc_code', $expense['loc_code'])` for immediate value
3. Added "-- Select Branch --" placeholder option to dropdowns in pettycash_ui.inc

## Pending
- [ ] Test the fix in browser
- [ ] Verify balance updates correctly when switching branches
