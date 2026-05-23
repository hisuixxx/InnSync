# Phase 2 Testing & Validation Guide

**Phase**: 2 (Guest Module Implementation)  
**Date**: May 13, 2026  
**Status**: Testing Phase

---

## 🧪 Test Environment Setup

### Prerequisites
1. Local development environment running (Laravel/PHP)
2. Database seeded with test guest accounts
3. Browser DevTools available
4. Network throttling tool available (Chrome DevTools)
5. Mobile device or browser emulator (Chrome DevTools)

### Test Accounts
```
Email: guest@test.com
Password: TestGuest123!
Role: guest

Email: guest2@test.com
Password: TestGuest456!
Role: guest
```

---

## 📱 Mobile Responsiveness Testing

### Test Breakpoints

#### 320px (iPhone SE / Small Mobile)
- [ ] Header logo visible and readable
- [ ] Navigation collapses into accessible menu
- [ ] Quick action buttons stack vertically
- [ ] Booking cards fit in single column
- [ ] Modals fit with padding
- [ ] All text is readable (min 14px)
- [ ] Touch targets are 44px minimum height
- [ ] No horizontal scroll

**Test Command (Chrome DevTools):**
```
Ctrl+Shift+M → Select "iPhone SE"
```

#### 640px (Large Mobile / Small Tablet)
- [ ] Navigation visible with some wrapping
- [ ] 2-column layouts display correctly
- [ ] Service cards show 2-3 per row
- [ ] Modals are full-width with margins
- [ ] Button sizes are comfortable for touch

**Test Command:**
```
Ctrl+Shift+M → Set width to 640px
```

#### 768px (Tablet)
- [ ] Full navigation visible
- [ ] 3-4 column layouts work
- [ ] Service grid shows 3 columns
- [ ] Modals can be narrower
- [ ] Desktop-like experience begins

**Test Command:**
```
Ctrl+Shift+M → Select "iPad"
```

#### 1024px+ (Desktop)
- [ ] All features visible
- [ ] Optimal layout for viewing
- [ ] Smooth interactions
- [ ] Hover states working
- [ ] Spacing comfortable for mouse

**Test Command:**
```
F12 → DevTools → Regular desktop view
```

### Mobile Functionality Tests

#### Touch Interactions
- [ ] **Tap booking card** → Details show in alert
- [ ] **Tap service card** → Booking modal opens
- [ ] **Tap modal close (X)** → Modal closes
- [ ] **Tap outside modal** → Modal closes
- [ ] **Tap action buttons** → Buttons respond immediately
- [ ] **Tap nav links** → Smooth scroll works
- [ ] **Swipe/drag** → No unexpected behaviors

#### Form Testing on Mobile
- [ ] **Service request form** → All fields accessible
- [ ] **Form focus** → Keyboard appears correctly
- [ ] **Form submission** → Works on mobile
- [ ] **Form labels** → Associated with inputs
- [ ] **Form validation** → Error messages appear

#### Text Legibility
- [ ] Font size minimum 14px at 320px
- [ ] Line height minimum 1.5
- [ ] Contrast ratio ≥ 4.5:1 (WCAG AA)
- [ ] No text shadows that reduce readability

---

## 🔋 Performance Testing

### Load Time Testing

#### Metrics to Track
```
First Contentful Paint (FCP): Target < 1.5s
Largest Contentful Paint (LCP): Target < 2.5s
Cumulative Layout Shift (CLS): Target < 0.1
```

**Test Process:**
1. Open Chrome DevTools → Lighthouse
2. Run "Mobile" and "Desktop" audits
3. Record scores for each metric
4. Check for performance issues

**Expected Lighthouse Scores:**
- Performance: 85+
- Accessibility: 90+
- Best Practices: 90+
- SEO: 90+

### Network Throttling Tests

#### Fast 3G
```
Download: 1.6 Mbps
Upload: 0.75 Mbps
Latency: 40ms
```

- [ ] Page loads under 3 seconds
- [ ] Data sections load progressively
- [ ] Skeleton loaders visible during load
- [ ] No blank screens

**Test Process:**
1. DevTools → Network tab
2. Set throttling to "Fast 3G"
3. Hard refresh (Cmd+Shift+R)
4. Observe load time and UX

#### Slow 3G
```
Download: 400 kbps
Upload: 400 kbps
Latency: 400ms
```

- [ ] Page remains usable
- [ ] Feedback given during wait
- [ ] No timeout errors
- [ ] User can interact while loading

### Asset Size Tests

| Asset | Size Target | Status |
|-------|-------------|--------|
| design-system.css | <50KB | ✅ |
| guest-dashboard.css | <30KB | ✅ |
| api-client.js | <10KB | ✅ |
| realtime.js | <15KB | ✅ |
| guest-controller.js | <50KB | ✅ |
| Total CSS | <80KB | ✅ |
| Total JS | <100KB | ✅ |

---

## ♿ Accessibility Testing

### Keyboard Navigation
- [ ] Tab through all focusable elements
- [ ] Shift+Tab goes backward
- [ ] Focus visible on all interactive elements
- [ ] Focus order logical and expected
- [ ] Can submit forms with Enter key
- [ ] Can close modals with Escape key
- [ ] No keyboard traps

**Test Command:**
```
Press Tab repeatedly through entire page
Use Shift+Tab to go backward
Use Enter/Space for buttons
Use Escape for modals
```

### Screen Reader Testing (NVDA / JAWS)

#### Page Title
- [ ] Announces "InnSync - Guest Portal"

#### Header
- [ ] Logo announced as "InnSync"
- [ ] Nav links announced with purpose
- [ ] User avatar labeled
- [ ] Logout button purpose clear

#### Bookings Section
- [ ] Section heading announced
- [ ] Booking count announced
- [ ] Each booking card has structure
- [ ] Status badges labeled correctly

#### Forms
- [ ] Labels associated with inputs
- [ ] Required fields indicated
- [ ] Validation errors announced
- [ ] Success messages announced

### Color Contrast
- [ ] Text on background ≥ 4.5:1 (AA)
- [ ] UI components ≥ 3:1 (AA)
- [ ] No information conveyed by color alone
- [ ] Dark mode maintains contrast

**Test Tool:** WebAIM Contrast Checker

---

## 🔄 Real-Time Updates Testing

### Setup Real-Time Test

#### Single Browser
1. Open guest dashboard in browser
2. Open second browser window with same account
3. Use first window to trigger changes
4. Verify second window updates in real-time

#### Test Scenarios

**Scenario 1: Booking Status Change**
- [ ] Load dashboard
- [ ] Manually update booking status in DB
- [ ] Dashboard updates within 2 seconds
- [ ] Status indicator changes color
- [ ] Notification appears

**Scenario 2: Order Status Update**
- [ ] Open room service modal
- [ ] Manually update order status in DB
- [ ] Dashboard refreshes orders
- [ ] Progress bar updates
- [ ] Toast notification appears

**Scenario 3: New Notification**
- [ ] System sends new notification via API
- [ ] Dashboard receives update
- [ ] Notifications panel updates
- [ ] Toast appears (optional)
- [ ] No page refresh needed

### Fallback Testing (Polling)

**Disable EventSource:**
1. DevTools → Network tab
2. Add request block pattern: `stream.php`
3. Watch dashboard fall back to polling
4. Verify updates still work
5. Check polling interval (should be 30s)

**Verify Polling:**
- [ ] Network tab shows regular polling requests
- [ ] Time between requests is consistent
- [ ] Updates still arrive (delayed)
- [ ] No error messages shown
- [ ] User experience acceptable

### Connection Recovery Testing

**Simulate Connection Loss:**
1. Open dashboard
2. DevTools → Network → Offline
3. Wait 5 seconds
4. DevTools → Network → Online
5. Wait for reconnection

- [ ] Dashboard handles offline gracefully
- [ ] No error messages shown to user
- [ ] Reconnects automatically
- [ ] Updates resume immediately
- [ ] No data loss

---

## 🧹 Functional Testing

### Authentication & Sessions

#### Login Flow
- [ ] Guest can log in with correct credentials
- [ ] Dashboard loads after login
- [ ] Session created successfully
- [ ] User name displayed in header
- [ ] User avatar shows correct initial

#### Logout Flow
- [ ] Logout button visible
- [ ] Click logout → redirects to login
- [ ] Session destroyed
- [ ] Cannot access dashboard with back button
- [ ] Must re-authenticate

#### Session Expiration
- [ ] Set session timeout to 5 minutes
- [ ] Wait for timeout
- [ ] Any API call returns 401
- [ ] Dashboard redirects to login
- [ ] Clear message shown

### Data Loading Tests

#### Bookings Load
- [ ] API called: `/api/hms.php?action=reservation.list`
- [ ] Data displays in cards
- [ ] Status shows correctly
- [ ] Dates formatted properly
- [ ] Empty state shows when no bookings
- [ ] Booking count accurate

#### Services Load
- [ ] API called: `/api/hms.php?action=service.list`
- [ ] Services display in grid
- [ ] Icons/images appear
- [ ] Prices formatted as currency
- [ ] Book buttons functional
- [ ] Fallback services appear if API fails

#### Orders Load
- [ ] API called: `/api/rms.php?action=order.list`
- [ ] Orders display with status
- [ ] Progress bar reflects status
- [ ] Items list shows correctly
- [ ] Totals calculated properly
- [ ] Empty state for no orders

#### Invoices Load
- [ ] API called: `/api/hms.php?action=invoice.list`
- [ ] Invoices show in descending date order
- [ ] Charges itemized correctly
- [ ] Tax calculated properly
- [ ] Grand total highlighted
- [ ] Download button works

### Modal Testing

#### Service Request Modal
- [ ] Opens with click
- [ ] Form fields present
- [ ] All dropdowns work
- [ ] Textarea accepts input
- [ ] Submit button sends data
- [ ] Closes after submit
- [ ] Cancel button works
- [ ] X button closes modal

#### Housekeeping Modal
- [ ] Opens with click
- [ ] Service dropdown populated
- [ ] Time picker works
- [ ] Checkbox functions
- [ ] Submit validates required fields
- [ ] Closes after successful submit

#### Billing Modal
- [ ] Opens with click
- [ ] Billing summary displays
- [ ] Totals calculated correctly
- [ ] No payment form (Phase 6)

### Error Handling

#### Network Errors
- [ ] 404 errors handled gracefully
- [ ] 500 errors show user-friendly message
- [ ] Timeout errors display toast
- [ ] User can retry

#### Validation Errors
- [ ] Empty required fields rejected
- [ ] Invalid email rejected
- [ ] Invalid phone rejected
- [ ] Error messages display clearly

#### API Errors
- [ ] Failed API calls show notification
- [ ] Error details logged to console
- [ ] User can retry action
- [ ] Dashboard remains functional

---

## 🔐 Security Testing

### Session Security
- [ ] `HttpOnly` cookie flag set
- [ ] `Secure` flag set (HTTPS)
- [ ] `SameSite=Strict` enforced
- [ ] CSRF token validated (if applicable)

### Headers
- [ ] `X-Frame-Options: DENY` prevents clickjacking
- [ ] `X-Content-Type-Options: nosniff` prevents MIME sniffing
- [ ] `X-XSS-Protection: 1; mode=block` present
- [ ] `Content-Security-Policy` restricts script sources

### Input Sanitization
- [ ] Form inputs escaped properly
- [ ] No script injection possible
- [ ] Special characters handled
- [ ] HTML entities encoded

### Authorization
- [ ] Can only access own data
- [ ] Cannot access other guest bookings
- [ ] Cannot modify other guest invoices
- [ ] Admin functions not accessible

---

## 📊 Cross-Browser Testing

### Desktop Browsers
- [ ] **Chrome 120+** - All features work
- [ ] **Firefox 121+** - All features work
- [ ] **Safari 17+** - All features work
- [ ] **Edge 120+** - All features work

### Mobile Browsers
- [ ] **Chrome Mobile** - All features work
- [ ] **Safari iOS** - All features work
- [ ] **Firefox Mobile** - All features work
- [ ] **Samsung Internet** - All features work

### Feature Support
- [ ] EventSource (SSE) supported or fallback to polling
- [ ] CSS Grid supported or graceful degradation
- [ ] CSS Custom Properties supported
- [ ] Flexbox supported
- [ ] LocalStorage available

---

## 📋 Test Execution Checklist

### Pre-Test
- [ ] Clear browser cache
- [ ] Clear cookies
- [ ] Close DevTools if testing performance
- [ ] Use incognito/private mode
- [ ] Test on actual devices if possible

### During Test
- [ ] Document any failures with:
  - Browser/OS
  - URL
  - Expected vs actual behavior
  - Screenshot/video
- [ ] Note performance metrics
- [ ] Check console for errors
- [ ] Verify no memory leaks

### Post-Test
- [ ] Compile test results
- [ ] Create bug report for failures
- [ ] Calculate pass rate
- [ ] Update documentation
- [ ] Commit test notes to repo

---

## 🐛 Bug Report Template

```markdown
## Bug: [Short Description]

**Severity**: [Critical/High/Medium/Low]
**Browser**: [Chrome 120, Firefox 121, Safari 17, etc.]
**OS**: [Windows 10, macOS 14, iOS 17, Android 14]
**Device**: [Desktop/Tablet/Mobile]

### Steps to Reproduce
1. [First step]
2. [Second step]
3. [...]

### Expected Behavior
[What should happen]

### Actual Behavior
[What actually happened]

### Screenshot/Video
[Attach if possible]

### Console Errors
[Paste any errors from DevTools console]

### Network Tab
[Any failed requests?]
```

---

## ✅ Signoff Criteria

Phase 2 testing complete when:

1. ✅ All mobile breakpoints tested and working
2. ✅ Performance meets Lighthouse targets
3. ✅ No critical or high-severity bugs
4. ✅ Accessibility tested and passing
5. ✅ Real-time updates tested and working
6. ✅ All functional tests passing
7. ✅ Security review completed
8. ✅ Cross-browser testing done
9. ✅ Documentation updated
10. ✅ Code reviewed and approved

---

## 📝 Test Results Template

| Test Category | Status | Notes |
|---|---|---|
| Mobile 320px | ✅/❌ | [Notes] |
| Mobile 640px | ✅/❌ | [Notes] |
| Mobile 768px | ✅/❌ | [Notes] |
| Desktop 1024px+ | ✅/❌ | [Notes] |
| Performance (FCP) | ✅/❌ | [Time] |
| Performance (LCP) | ✅/❌ | [Time] |
| Lighthouse Score | ✅/❌ | [Score] |
| Keyboard Navigation | ✅/❌ | [Notes] |
| Screen Reader | ✅/❌ | [Notes] |
| Real-Time Updates | ✅/❌ | [Notes] |
| Polling Fallback | ✅/❌ | [Notes] |
| Auth & Sessions | ✅/❌ | [Notes] |
| Data Loading | ✅/❌ | [Notes] |
| Modals | ✅/❌ | [Notes] |
| Error Handling | ✅/❌ | [Notes] |
| Security | ✅/❌ | [Notes] |
| Chrome | ✅/❌ | [Version] |
| Firefox | ✅/❌ | [Version] |
| Safari | ✅/❌ | [Version] |
| Edge | ✅/❌ | [Version] |

---

## 🎯 Next Steps After Testing

1. Fix any critical bugs
2. Document remaining known issues
3. Create user documentation
4. Prepare for Phase 3 (Real-Time Infrastructure)
5. Plan Phase 4 (Kitchen Operations)

---

**Document Version**: 1.0  
**Created**: May 13, 2026  
**Last Updated**: May 13, 2026
