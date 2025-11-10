# Admin Settings Section Integration

## Overview

This design document outlines the integration of a comprehensive Settings section in the admin panel of VirSprout V2. The settings section will enable role-based administration by introducing a two-tier access system: Admin and Staff. The key features include staff account management restricted to Admins only, password change functionality for all authenticated administrators, and dark mode theme toggle.

## Business Goals

- Establish role hierarchy to delegate operational tasks while maintaining system integrity
- Enable secure password management without requiring external assistance
- Improve user experience through customizable interface themes
- Maintain audit trail for administrative actions

## File Structure

The Settings section will follow the existing admin structure and create new organized directories:

```
admin/
├── settings.php                    # Main settings page (unified interface)
├── settings/                      # Settings-specific backend files
│   ├── staff_list.php            # API: Get staff list (GET)
│   ├── staff_create.php          # API: Create staff account (POST)
│   ├── staff_update.php          # API: Update staff account (POST)
│   ├── staff_archive.php         # API: Archive/restore staff (POST)
│   ├── change_password.php       # API: Change password (POST)
│   ├── update_theme.php          # API: Update theme preference (POST)
│   └── get_theme.php             # API: Get current theme (GET)
│
includes/
├── settings_auth.php             # Settings role authorization functions
│
db/
├── add_admin_settings.sql        # Migration script for settings features
│
assets/
├── css/
│   ├── custom.css                # Main custom CSS (light theme base)
│   └── dark-theme.css            # Dark theme overrides (or integrated in custom.css)
├── js/
    ├── settings.js               # Settings page JavaScript (staff management, password, theme)
    └── theme-toggle.js           # Theme toggle utility (can be part of main.js)
```

### File Responsibilities

| File | Purpose | Key Functions |
|------|---------|---------------|
| admin/settings.php | Main settings interface page | Renders all settings sections, handles role-based visibility |
| admin/settings/staff_list.php | Staff list API endpoint | Returns JSON array of staff with archive filter |
| admin/settings/staff_create.php | Staff creation endpoint | Validates input, creates user, returns success/error |
| admin/settings/staff_update.php | Staff update endpoint | Validates changes, updates record, returns status |
| admin/settings/staff_archive.php | Archive/restore endpoint | Toggles archived status, logs action |
| admin/settings/change_password.php | Password change endpoint | Verifies current, validates new, updates hash |
| admin/settings/update_theme.php | Theme update endpoint | Saves preference to user_preferences table |
| admin/settings/get_theme.php | Theme retrieval endpoint | Returns current user's theme preference |
| includes/settings_auth.php | Authorization helpers | requireAdminRole(), getCurrentUserRole() |
| assets/js/settings.js | Settings page interactions | Modal control, AJAX calls, validation |
| assets/css/dark-theme.css | Dark mode styles | CSS custom property overrides for dark theme |
| db/add_admin_settings.sql | Database migration | ALTER TABLE, CREATE TABLE statements |

### Role-Based Access Control Model

The system will implement a two-tier administrative access model:

| Role | Privileges | Restrictions |
|------|-----------|--------------|
| Admin | Full system access including staff management, all CRUD operations, system settings | None |
| Staff | Access to operational sections: donations, events, volunteers, users, chat, updates | Cannot create/manage staff accounts, cannot access admin-only settings |

### Component Structure

The settings section consists of three primary functional modules:

1. Staff Account Management Module
2. Password Change Module  
3. Theme Preference Module

## Database Design

### Schema Modifications

#### admin_users Table Enhancement

The existing admin_users table requires the following modifications to support role-based access:

| Column Name | Data Type | Constraints | Purpose |
|------------|-----------|-------------|---------|
| role | VARCHAR(20) | DEFAULT 'staff', NOT NULL | Distinguishes between 'admin' and 'staff' |
| name | VARCHAR(255) | NULL | Full display name for UI |
| archived | TINYINT(1) | DEFAULT 0 | Soft delete flag for account deactivation |
| updated_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Track last modification |

#### user_preferences Table Creation

A new table to store user-specific interface preferences:

| Column Name | Data Type | Constraints | Purpose |
|------------|-----------|-------------|---------|
| id | INT | AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| admin_user_id | INT | FOREIGN KEY, NOT NULL | Reference to admin_users.id |
| theme | ENUM('light', 'dark') | DEFAULT 'light' | Theme preference |
| created_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Record creation time |
| updated_at | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update time |

### Data Migration Strategy

Existing admin_users records must be migrated to ensure backward compatibility:

- All existing admin accounts will be assigned role 'admin' to preserve current access levels
- Default theme 'light' will be set for all existing users via user_preferences insertion
- Migration script will verify data integrity before committing changes

## Feature Specifications

### 1. Staff Account Management

#### Access Control

- Feature Visibility: Only users with role = 'admin' can access staff management interface
- Navigation Integration: Add "Staff Accounts" link under a new "Settings" section in admin sidebar
- Authorization Check: Server-side validation on all staff management endpoints

#### Staff Account Operations

##### Create Staff Account

Input Requirements:
- Full Name: Required, 3-100 characters, alphanumeric with spaces
- Email: Required, valid email format, unique in admin_users table
- Username: Required, 3-50 characters, alphanumeric with underscores, unique
- Initial Password: Required, minimum 8 characters, must include uppercase, lowercase, number

Validation Rules:
- Email uniqueness check against admin_users table
- Username uniqueness check against admin_users table
- Password strength validation before hashing

System Behavior:
- Password hashed using PHP password_hash() with PASSWORD_DEFAULT algorithm
- New record created with role = 'staff', archived = 0
- Default preference record created in user_preferences with theme = 'light'
- Audit log entry created recording admin_id, action 'create_staff', staff email

##### View Staff Accounts

Display Format: Tabular list with columns:
- ID
- Name
- Username
- Email
- Status (Active/Archived)
- Created Date
- Actions (Edit, Archive/Restore)

Data Filtering:
- Default view shows only active staff (archived = 0)
- Toggle option to view archived staff
- Exclude admin role users from staff list

##### Edit Staff Account

Editable Fields:
- Full Name
- Email (with uniqueness validation excluding current record)
- Username (with uniqueness validation excluding current record)
- Password (optional, only if user wants to reset)

Restricted Fields:
- Role cannot be changed (staff remains staff)
- Created timestamp preserved
- ID immutable

System Behavior:
- Update only modified fields
- If password field populated, hash and update; otherwise preserve existing hash
- Audit log entry for modification

##### Archive/Restore Staff Account

Archive Action:
- Set archived = 1 for target staff user
- Preserve all data for audit purposes
- Prevent login by archived users via authentication check
- Audit log entry created

Restore Action:
- Set archived = 0 for target staff user
- Re-enable login capability
- Audit log entry created

Security Constraints:
- Admin users cannot archive their own account
- At least one active admin must exist in the system at all times

### 2. Password Change Functionality

#### Access Control

- Feature Availability: All authenticated admin and staff users
- Navigation: "Change Password" link in Settings section or user profile menu
- Authorization: Session-based verification of admin_id or staff_id

#### Password Change Process

Input Requirements:
- Current Password: Required for identity verification
- New Password: Required, minimum 8 characters, must include uppercase, lowercase, number
- Confirm New Password: Required, must match New Password exactly

Validation Sequence:
1. Verify current password matches stored hash for authenticated user
2. Ensure new password meets strength requirements
3. Confirm new password and confirmation match
4. Ensure new password differs from current password

System Behavior on Success:
- Hash new password using password_hash() with PASSWORD_DEFAULT
- Update password field in admin_users table for current user
- Audit log entry created recording password change action
- Display success message to user
- Optionally: Force re-login for security (session invalidation)

Error Handling:
- Invalid current password: Display error, do not reveal password details
- Weak new password: Display specific requirements not met
- Password mismatch: Display clear mismatch error
- Database error: Log error, display generic message to user

### 3. Dark Mode Theme Toggle

#### Theme Persistence Strategy

Storage Mechanism:
- User theme preference stored in user_preferences table
- Linked to admin_user_id for multi-device consistency
- Default theme: 'light' for new users

#### Theme Application Workflow

Initial Page Load:
1. Query user_preferences table for current admin_user_id
2. Retrieve theme value (light or dark)
3. Apply corresponding CSS classes to root HTML element
4. Store theme in JavaScript variable for client-side persistence

Theme Toggle Action:
1. User clicks theme toggle button in UI
2. JavaScript updates DOM by toggling theme class
3. AJAX request sent to server to update user_preferences.theme
4. Server validates session and updates database record
5. Server responds with success confirmation
6. Theme persists across page navigations and sessions

#### CSS Implementation Strategy

Theme Styling Approach:
- Use CSS custom properties (CSS variables) for color management
- Define light theme variables as default in :root
- Override variables in .dark-theme class
- Apply .dark-theme class to body or html element based on user preference

Key Theme Variables:

| Variable Name | Light Theme | Dark Theme | Usage |
|--------------|-------------|------------|-------|
| --bg-primary | #FFFFFF | #1F2937 | Main background |
| --bg-secondary | #F8FAFC | #111827 | Secondary backgrounds |
| --text-primary | #1E293B | #F1F5F9 | Primary text |
| --text-secondary | #64748B | #94A3B8 | Secondary text |
| --border-color | #E2E8F0 | #374151 | Borders and dividers |
| --primary-color | #0EA5E9 | #0EA5E9 | Brand color (unchanged) |

Component Coverage:
- Navigation sidebar
- Header bar
- Content areas
- Cards and panels
- Forms and inputs
- Tables
- Modals and overlays
- Buttons (context-appropriate adjustments)

## User Interface Design

### Settings Section Navigation

The Settings section will be added to the admin navigation sidebar following the existing navigation structure pattern. It will be positioned after the Content section and before the Logout button.

Navigation Hierarchy:

```
Admin Sidebar
├── Dashboard
├── Donation Management (Section)
│   ├── Donations
│   └── Resource Needs
├── Volunteer Management (Section)
│   ├── Events
│   └── Volunteers
├── User Management (Section)
│   ├── Users
│   └── Chat
├── Content (Section)
│   └── Updates
├── Settings (NEW Section Header)
│   ├── Staff Accounts (Admin Only - navigates to /admin/settings.php)
│   ├── Change Password (All Users - modal or section within settings)
│   └── Appearance (All Users - theme toggle within settings)
└── Logout
```

Navigation Integration in nav_admin.php:
- Add new Settings section header with divider styling matching existing sections
- Section header text: "Settings" with uppercase, tracking-wider, opacity-60 styling
- Use gear icon (fa-solid fa-gear) for Settings items
- Staff Accounts link only rendered when user role = 'admin'
- Change Password and Appearance available to all authenticated admin users
- Active page highlight using existing active class pattern (bg-white bg-opacity-20)

Visual Indicators:
- Settings section header follows existing section header pattern
- Staff Accounts item conditionally rendered based on role check
- When staff users are logged in, Staff Accounts link is hidden entirely
- Active menu item receives background highlight and border-left accent
- Consistent hover effects (hover:bg-white hover:bg-opacity-10)

### Settings Page Structure

Primary Settings Page (/admin/settings.php):

The settings page serves as a unified interface containing all settings modules in a tabbed or sectioned layout.

Page Header:
- Page title: "Settings" with gear icon (fa-solid fa-gear)
- Breadcrumb: Dashboard > Settings
- Admin name and current role badge displayed

Settings Navigation Tabs (or Section Cards):
1. Staff Accounts (Admin Only)
2. Change Password (All Users)
3. Appearance & Theme (All Users)

Layout Structure:
- Use card-based layout for each settings module
- Consistent spacing and styling matching existing admin pages
- Responsive grid layout (1 column mobile, 2-3 columns desktop where appropriate)

### Staff Account Management Interface

Staff Accounts Section (within /admin/settings.php or dedicated tab):

Section Header:
- Title: "Staff Account Management" with user-group icon
- Subtitle: "Manage staff members who can access the admin panel"
- Statistics cards showing:
  - Total Active Staff count
  - Total Archived Staff count
  - Recently Added (last 7 days) count

Actions Bar:
- Button "Add New Staff" (primary blue button, top-right)
- Toggle "Show Archived Staff" (switch control)
- Search input for filtering staff by name/email

Data Table:
- Columns: ID, Name, Username, Email, Status Badge, Created Date, Actions
- Status badge: Green "Active" or Gray "Archived"
- Actions dropdown: Edit, Archive (or Restore if archived)
- Sorting capability on Name, Email, Created Date columns
- Pagination for lists exceeding 20 records
- Empty state message when no staff exists: "No staff accounts found. Click 'Add New Staff' to create one."

Add/Edit Staff Modal:
- Modal overlay with centered form
- Form fields: Name, Email, Username, Password (with show/hide toggle)
- Cancel and Save buttons
- Real-time validation feedback
- Success/error messages

### Password Change Interface

Password Change Section (within /admin/settings.php):

Section Header:
- Title: "Change Password" with lock icon (fa-solid fa-lock)
- Subtitle: "Update your account password for security"
- Last changed indicator: "Last changed: [date]" (if tracked)

Form Layout:
- Card-based centered form (max-width 600px)
- Security icon visual emphasis
- Three password input fields:
  1. Current Password (with show/hide toggle icon)
  2. New Password (with show/hide toggle icon)
  3. Confirm New Password (with show/hide toggle icon)
- Password strength indicator bar below New Password field
  - Weak (red), Medium (yellow), Strong (green)
  - Text feedback: "Weak", "Medium", "Strong"
- Password requirements list displayed:
  - Minimum 8 characters
  - At least one uppercase letter
  - At least one lowercase letter
  - At least one number
- Submit button: "Update Password" (primary blue)
- Cancel button or link: "Cancel" (secondary gray)

Visual Feedback:
- Password strength meter (weak, medium, strong) with color coding
- Field-level validation messages
- Success notification banner on completion
- Error messages positioned near relevant fields

### Appearance & Theme Interface

Appearance Section (within /admin/settings.php):

Section Header:
- Title: "Appearance & Theme" with palette icon (fa-solid fa-palette)
- Subtitle: "Customize your admin panel appearance"

Theme Selection:

Option 1 - Quick Toggle (Recommended for MVP):
- Label: "Theme Mode"
- Toggle switch control with Sun (light) and Moon (dark) icons
- Current selection highlighted
- Instant apply on toggle (no confirmation needed)
- Success message: "Theme updated successfully"

Option 2 - Card Selection (Enhanced UX):
- Two theme cards side by side:
  - Light Theme Card: Preview thumbnail, "Light" label, radio button
  - Dark Theme Card: Preview thumbnail, "Dark" label, radio button
- Selected theme has blue border highlight
- "Apply Theme" button below cards
- Confirmation message on successful theme change

Additional Header Integration:
- Small theme toggle icon in admin header bar (top-right near admin name)
- Click icon to instantly toggle between light/dark
- Persists selection to database immediately
- Syncs with Settings page selection

## Security Considerations

### Authentication & Authorization

Role Verification Strategy:
- Server-side role check on all settings endpoints
- Middleware function to verify admin role for staff management routes
- Return 403 Forbidden for unauthorized role access attempts
- Log unauthorized access attempts for security monitoring

Session Security:
- Session-based authentication using $_SESSION['admin_id']
- Session timeout after 30 minutes of inactivity
- Regenerate session ID on password change
- Secure session cookies with HttpOnly and SameSite flags

### Password Security

Hashing Standard:
- Use PHP password_hash() with PASSWORD_DEFAULT algorithm (currently bcrypt)
- Minimum cost factor of 10 (default)
- Never store or log plaintext passwords
- Clear password variables from memory after hashing

Password Policy Enforcement:
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- Optional: Special character requirement for enhanced security

### Input Validation & Sanitization

Server-Side Validation:
- Validate all input fields against defined constraints
- Use prepared statements for all database queries
- Sanitize email inputs using FILTER_SANITIZE_EMAIL
- Escape output for HTML rendering
- CSRF token validation for state-changing operations

SQL Injection Prevention:
- Exclusive use of PDO prepared statements with bound parameters
- No dynamic SQL query construction from user input
- Input type enforcement matching database column types

XSS Prevention:
- Output encoding using htmlspecialchars() for all user-supplied data
- Content Security Policy headers to restrict script sources
- Avoid inserting user data into JavaScript contexts without proper escaping

### Audit Trail

Logged Events:
- Staff account creation (admin_id, staff email, timestamp)
- Staff account modification (admin_id, staff_id, changed fields, timestamp)
- Staff account archive/restore (admin_id, staff_id, action, timestamp)
- Password changes (admin_id, timestamp, IP address)
- Failed login attempts (email attempted, IP address, timestamp)
- Unauthorized access attempts (admin_id, attempted resource, timestamp)

Log Storage:
- Use existing audit_logs table
- User_type field set to 'admin' or 'staff' based on actor role
- Include IP address and user agent for forensic analysis
- Retention period: minimum 90 days for compliance

## API Endpoints

### Staff Management Endpoints

| Endpoint | Method | Access | Purpose | Request Body | Response |
|----------|--------|--------|---------|--------------|----------|
| /admin/settings/staff_list.php | GET | Admin | Retrieve staff list | archived (optional query param) | JSON array of staff objects |
| /admin/settings/staff_create.php | POST | Admin | Create new staff | name, email, username, password | Success/error JSON with created ID |
| /admin/settings/staff_update.php | POST | Admin | Update staff details | id, name, email, username, password (optional) | Success/error JSON |
| /admin/settings/staff_archive.php | POST | Admin | Archive/restore staff | id, action (archive/restore) | Success/error JSON |

### Password Management Endpoint

| Endpoint | Method | Access | Purpose | Request Body | Response |
|----------|--------|--------|---------|--------------|----------|
| /admin/settings/change_password.php | POST | Admin/Staff | Update password | current_password, new_password, confirm_password | Success/error JSON |

### Theme Management Endpoint

| Endpoint | Method | Access | Purpose | Request Body | Response |
|----------|--------|--------|---------|--------------|----------|
| /admin/settings/update_theme.php | POST | Admin/Staff | Update theme preference | theme (light/dark) | Success/error JSON |
| /admin/settings/get_theme.php | GET | Admin/Staff | Retrieve current theme | None | JSON with theme value |

## Implementation Workflow

### Phase 1: Database Preparation

1. Create database migration script (db/add_admin_settings.sql) containing:
   - ALTER TABLE admin_users ADD COLUMN role VARCHAR(20) DEFAULT 'staff' NOT NULL
   - ALTER TABLE admin_users ADD COLUMN name VARCHAR(255) NULL
   - ALTER TABLE admin_users ADD COLUMN archived TINYINT(1) DEFAULT 0
   - ALTER TABLE admin_users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
   - CREATE TABLE user_preferences with all specified columns
   - UPDATE existing admin_users SET role = 'admin' to preserve current access
   - INSERT default preferences for existing admin users
2. Test migration script on development database
3. Verify table structure matches design specifications
4. Create database backup before production migration
5. Execute migration on production with rollback plan ready

### Phase 2: Backend Logic Development

1. Create /includes/settings_auth.php:
   - Function requireAdminRole() to check if user has role = 'admin'
   - Function getCurrentUserRole() to retrieve session user's role
   - Integrate with existing admin_auth.php without breaking current flow

2. Develop /admin/settings/staff_crud.php (or individual files per operation):
   - createStaff() function with validation and hashing
   - getStaffList() function with archived filter parameter
   - updateStaff() function with uniqueness checks
   - archiveStaff() and restoreStaff() functions with audit logging
   - All functions use PDO prepared statements

3. Create /admin/settings/password_handler.php:
   - validateCurrentPassword() function
   - changePassword() function with strength validation
   - Audit log integration
   - Session regeneration on successful change

4. Develop /admin/settings/theme_handler.php:
   - getThemePreference() function querying user_preferences
   - updateThemePreference() function with session validation
   - Return JSON responses for AJAX integration

5. Create API endpoints in /admin/settings/ directory:
   - staff_list.php (GET - returns JSON array)
   - staff_create.php (POST - creates staff, returns ID)
   - staff_update.php (POST - updates staff record)
   - staff_archive.php (POST - archives/restores staff)
   - change_password.php (POST - updates password)
   - update_theme.php (POST - saves theme preference)
   - get_theme.php (GET - retrieves current theme)

6. Integrate audit logging:
   - Call logAdminActivity() from admin_auth.php for all settings actions
   - Log staff management actions with details
   - Log password changes with IP address
   - Log theme changes (optional, for analytics)

### Phase 3: Frontend Interface Development

1. Update /templates/nav_admin.php:
   - Add Settings section header after Content section
   - Add conditional rendering for Staff Accounts link (admin role only)
   - Add Change Password link (all users)
   - Add Appearance link (all users)
   - Maintain existing navigation structure and styling

2. Create /admin/settings.php (main settings page):
   - Include admin_auth.php for authentication
   - Include header.php and nav_admin.php
   - Create tabbed or sectioned layout for settings modules
   - Implement role-based section visibility
   - Include footer_admin.php

3. Build Staff Accounts Section within settings.php:
   - Statistics cards showing staff counts
   - "Add New Staff" button triggering modal
   - Staff list table with sorting and pagination
   - Archive toggle functionality
   - Search/filter input

4. Create Staff Add/Edit Modal:
   - Modal overlay with form (id="staffModal")
   - Form fields: name, email, username, password
   - Client-side validation with real-time feedback
   - Show/hide password toggle
   - AJAX form submission to staff_create.php or staff_update.php
   - Success/error message display
   - Close and reset modal on completion

5. Build Password Change Section:
   - Card layout with password change form
   - Three password fields with show/hide toggles
   - Password strength meter using JavaScript
   - Real-time validation feedback
   - AJAX form submission to change_password.php
   - Success message and optional session regeneration

6. Create Appearance & Theme Section:
   - Theme toggle switch or card selection
   - Event listener for theme change
   - AJAX call to update_theme.php on selection
   - Apply theme class to body/html immediately
   - Success feedback to user

7. Implement Dark Theme CSS:
   - Create /assets/css/dark-theme.css or add to custom.css
   - Define CSS custom properties for light theme (default)
   - Define dark theme overrides in .dark-theme class
   - Cover all admin panel components: sidebar, header, content, tables, forms, modals
   - Test theme transitions for smooth visual changes

8. Add Theme Toggle to Header Bar:
   - Insert theme toggle icon in header (near admin name)
   - JavaScript click handler to toggle theme
   - Sync with settings page selection
   - Persist immediately via AJAX

### Phase 4: Integration & Testing

1. Integration Testing:
   - Test complete staff account lifecycle (create, view, edit, archive, restore)
   - Verify role-based access control (staff cannot access staff management)
   - Test password change with various scenarios (wrong current, weak new, mismatch)
   - Verify theme persistence across multiple pages and sessions
   - Test concurrent admin and staff user sessions

2. Role-Based Access Testing:
   - Login as admin, verify access to all settings sections
   - Login as staff, verify Staff Accounts section is hidden
   - Attempt direct URL access to staff management as staff user (should return 403)
   - Verify audit logs capture unauthorized access attempts

3. Security Testing:
   - Test SQL injection on all input fields
   - Test XSS payload injection in staff name, email fields
   - Test CSRF by submitting forms without valid tokens (if implemented)
   - Test session hijacking and fixation scenarios
   - Verify password hashing uses secure algorithm
   - Test brute force protection on password change attempts

4. Usability Testing:
   - Admin creates multiple staff accounts successfully
   - Staff user changes password without errors
   - Theme toggle works smoothly without page reload glitches
   - Error messages are clear and actionable
   - Success messages appear and disappear appropriately

5. Cross-Browser and Responsive Testing:
   - Test on Chrome, Firefox, Safari, Edge
   - Test responsive layout on mobile, tablet, desktop
   - Verify dark theme renders correctly across browsers
   - Test modal dialogs on various screen sizes

6. Performance Testing:
   - Measure page load time with theme preference query
   - Test staff list pagination with 100+ records
   - Verify database query optimization with indexes
   - Test concurrent theme changes by multiple users

### Phase 5: Deployment & Documentation

1. Deployment Preparation:
   - Create deployment checklist
   - Backup production database before migration
   - Test migration script on staging environment
   - Prepare rollback script in case of issues

2. Production Deployment:
   - Execute database migration script
   - Deploy updated PHP files to server
   - Deploy new CSS files and JavaScript
   - Clear server-side cache if applicable
   - Verify file permissions on new directories

3. Post-Deployment Verification:
   - Login as existing admin user, verify role = 'admin'
   - Access Settings section, verify all features work
   - Create test staff account
   - Login as test staff user, verify restricted access
   - Change password as staff user
   - Toggle theme and verify persistence
   - Monitor error logs for any runtime errors

4. User Documentation:
   - Create admin user guide for Settings section
   - Document staff account creation process
   - Document password change procedure
   - Document theme customization options
   - Include screenshots for clarity

5. Technical Documentation:
   - Document database schema changes
   - Document new API endpoints and parameters
   - Document role-based access control implementation
   - Update system architecture diagrams
   - Document theme CSS variable structure

6. Monitoring & Feedback:
   - Monitor audit logs for settings-related actions
   - Track error logs for any exceptions
   - Gather user feedback on Settings interface usability
   - Monitor database query performance
   - Plan iterative improvements based on feedback

## Error Handling Strategy

### User-Facing Errors

Display Strategy:
- Use contextual error messages positioned near relevant form fields
- Provide actionable guidance for error resolution
- Avoid exposing technical details or system information
- Use consistent error styling across all settings pages

Common Error Scenarios:

| Error Condition | User Message | System Action |
|----------------|--------------|---------------|
| Duplicate email during staff creation | "This email is already in use. Please use a different email." | Return 400 status, log attempt |
| Duplicate username | "This username is taken. Please choose another." | Return 400 status, log attempt |
| Weak password | "Password must be at least 8 characters and include uppercase, lowercase, and number." | Return 400 status, highlight field |
| Incorrect current password | "Current password is incorrect." | Return 401 status, log failed attempt |
| Unauthorized access attempt | "You do not have permission to access this feature." | Return 403 status, log attempt |
| Database connection failure | "Unable to process request. Please try again later." | Return 500 status, log error details |

### System-Level Error Handling

Logging Strategy:
- Log all errors to PHP error log with timestamp and context
- Include stack trace for debugging purposes
- Categorize errors by severity: INFO, WARNING, ERROR, CRITICAL
- Monitor error logs for recurring issues

Graceful Degradation:
- Display fallback content if theme preference cannot be loaded
- Disable staff management UI if role verification fails
- Provide retry mechanism for transient errors
- Maintain session stability even if non-critical operations fail

## Testing Strategy

### Unit Testing

Backend Testing Focus:
- Role verification functions
- Password hashing and verification
- Input validation logic
- Database query execution
- Audit log creation

Test Data:
- Valid and invalid email formats
- Passwords meeting and failing strength requirements
- Duplicate and unique usernames/emails
- Edge cases: empty strings, SQL injection attempts, XSS payloads

### Integration Testing

End-to-End Scenarios:
- Complete staff account creation workflow
- Password change process with session verification
- Theme toggle and persistence across page loads
- Role-based access control for all settings endpoints
- Concurrent user theme preference updates

### Security Testing

Penetration Testing Focus:
- SQL injection attempts on all form inputs
- XSS payload injection in text fields
- CSRF token bypass attempts
- Session fixation and hijacking tests
- Unauthorized role elevation attempts
- Brute force password attempts

### User Acceptance Testing

Usability Validation:
- Admin creates and manages staff accounts successfully
- Staff users can change passwords without assistance
- Theme preferences persist correctly
- Error messages are clear and helpful
- Interface is intuitive and responsive

## Performance Considerations

### Database Optimization

Indexing Strategy:
- Add index on admin_users.role for role-based queries
- Add index on admin_users.email for login lookups
- Add index on user_preferences.admin_user_id for theme retrieval
- Add composite index on admin_users(role, archived) for staff lists

Query Optimization:
- Use SELECT with specific columns instead of SELECT *
- Limit result sets with pagination for large staff lists
- Cache theme preferences in session to reduce database reads

### Frontend Performance

CSS Efficiency:
- Minimize CSS custom property declarations
- Use CSS transitions for smooth theme switching
- Avoid expensive CSS selectors
- Lazy load theme-related assets if necessary

JavaScript Optimization:
- Debounce theme toggle to prevent rapid API calls
- Cache DOM element references for theme application
- Use event delegation for dynamic staff list actions
- Minimize reflows during theme transitions

## Accessibility Considerations

### WCAG Compliance

Color Contrast:
- Ensure minimum 4.5:1 contrast ratio for normal text in both themes
- Ensure minimum 3:1 contrast ratio for large text
- Test color contrast with automated tools

Keyboard Navigation:
- All interactive elements accessible via keyboard
- Visible focus indicators on all form fields and buttons
- Logical tab order through settings forms
- Escape key closes modals

Screen Reader Support:
- Descriptive ARIA labels for all form inputs
- ARIA live regions for dynamic success/error messages
- Semantic HTML structure with proper heading hierarchy
- Alt text for theme toggle icons

### User Experience Enhancements

Form Accessibility:
- Label elements properly associated with inputs
- Error messages programmatically linked to fields
- Clear visual distinction between required and optional fields
- Inline validation feedback without page reload

Theme Accessibility:
- Theme toggle includes text label in addition to icon
- Theme change announced to screen readers
- High contrast mode compatibility
- Respect user's system theme preference as default (optional enhancement)

## Future Enhancements

### Potential Feature Additions

Advanced Role Management:
- Granular permissions beyond admin/staff binary
- Custom role creation with permission matrix
- Role-based dashboard customization

Staff Activity Monitoring:
- Detailed activity logs per staff member
- Performance metrics dashboard
- Login history tracking

Enhanced Theme Options:
- Additional theme variants (high contrast, sepia)
- Custom color scheme builder
- Per-module theme overrides

Two-Factor Authentication:
- Optional 2FA for admin accounts
- TOTP-based authentication
- Backup codes for account recovery

### Scalability Considerations

Multi-Tenancy Support:
- Separate admin hierarchies per organization
- Isolated staff management per tenant
- Tenant-specific theme customization

API Expansion:
- RESTful API for settings management
- Webhook support for staff account events
- Bulk staff import/export functionality
