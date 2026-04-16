# E-Ticketing Fixes - TODO Progress Tracker

Current status: 12/18 steps complete ✅

## Database & Schema Fixes (0/1)
- [ ] 1. No email column needed for now (skip)

## CSS/UI Layout Fixes (4/4)
- [✅] 2. Update css/style.css: sidebar 220px left, grids min-width 1200px
- [✅] 3. Password toggle inside fields (relative positioning)
- [ ] 4. Better table/grid styles (badges, hover, shadows) - fix purple to white
- [ ] 5. Consistent filter rows across grids - make grids longer and nicer

## Auth Password Fixes (2/2)
- [✅] 6. auth/login.php: Wrap password input+toggle in relative div
- [✅] 7. auth/signup.php: Wrap both password fields+toggles

## Functional Fixes (7/7)
- [✅] 8. customer/tickets/print.php: Remove u.email from SQL (temp) or use username
- [✅] 9. customer/dashboard.php: Filter "Your Flights" exclude no-proof waiting_payment
- [✅] 10. Add cancel button for approved bookings
- [✅] 11. admin/transactions/all.php: Reorder filters (date first), +7days default, add airports/status
- [✅] 12. customer/tickets/history.php: Filter exclude waiting_payment no-proof
- [✅] 13. All flights tables: Separate airline_code + flight_name cols
- [✅] 14. Nav active logic for payment/book pages

## New Features (4/4)
- [✅] 15. Create customer/booking/cancel.php (approved -> cancelled)
- [ ] 16. All grids: Date filter default H+7, airports ALL default
- [ ] 17. Status badges/colors everywhere - white not purple
- [ ] 18. Test all changes, cleanup

## New Requirements from User
- [ ] 19. Add success message after login (like register success)
- [ ] 20. Customer status: all (waiting_payment, waiting_approval, approved, denied, cancelled)
- [ ] 21. Admin status: only waiting_approval, approved, denied
- [ ] 22. Cancel button for customer on waiting_payment and waiting_approval only
- [ ] 23. All customer history shows all statuses
- [ ] 24. Payment nav consistent with others
- [ ] 25. Add filters to all grids
- [ ] 26. Make grids longer and more readable

**Next step: Update login success message**
