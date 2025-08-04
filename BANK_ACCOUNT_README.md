# Bank Account Management System

## Overview
The bank account management system allows users to add, edit, and manage their bank account details for receiving payments from their transactions.

## Features

### 1. Bank Account Management
- **Add Bank Account**: Users can add multiple bank accounts with detailed information
- **Edit Bank Account**: Users can modify existing bank account details
- **Delete Bank Account**: Users can remove bank accounts they no longer use
- **Set Default Account**: Users can designate one account as default for payments

### 2. Bank Account Information
Each bank account includes:
- **Account Name**: Name of the account holder
- **Account Number**: Bank account number (minimum 10 digits)
- **Bank Name**: Name of the bank
- **Account Type**: Savings, Current, or Checking account
- **Default Status**: Whether this is the default account for payments

### 3. Integration with Transactions
- **Giftcard Sales**: Users must select a bank account when selling giftcards
- **Payment Processing**: Admin can see which bank account to pay into
- **Transaction History**: Shows bank account details in transaction history

## Database Schema

### Bank Accounts Table
```sql
CREATE TABLE bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_name VARCHAR(255) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    bank_name VARCHAR(255) NOT NULL,
    account_type ENUM('savings', 'current', 'checking') NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Updated Transactions Table
```sql
-- Added bank_account_id column to transactions table
bank_account_id INT NULL,
FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id) ON DELETE SET NULL
```

## User Interface

### Bank Accounts Page (`bank-accounts/index.php`)
- **Default Account Display**: Shows the user's default bank account prominently
- **Account List**: Table showing all user's bank accounts
- **Action Buttons**: Edit, delete, and set default options for each account
- **Add Account Modal**: Form to add new bank account
- **Edit Account Modal**: Form to modify existing account

### Giftcard Sell Integration
- **Bank Account Selection**: Required dropdown in sell modal
- **Default Account**: Automatically selects user's default account
- **Validation**: Ensures user has at least one bank account before selling
- **Transaction History**: Shows bank account details in transaction list

## File Structure
```
bank-accounts/
├── index.php (Main bank account management page)
├── get_account.php (AJAX endpoint for account details)
giftcard/
├── sell.php (Updated with bank account selection)
includes/
├── sidebar.php (Added bank accounts navigation link)
database/
├── schema.sql (Updated with bank_accounts table)
```

## User Flow

### Adding Bank Account
1. User navigates to "Bank Accounts" in sidebar
2. Clicks "Add Bank Account" button
3. Fills in account details (name, number, bank, type)
4. Optionally sets as default account
5. Submits form to create account

### Selling Giftcard with Bank Account
1. User clicks "Sell Giftcard" on any giftcard
2. Modal opens with bank account selection required
3. User selects bank account for payment
4. User fills in giftcard details and amount
5. Transaction is created with bank account linked

### Managing Bank Accounts
1. **Set Default**: Click star icon to set account as default
2. **Edit Account**: Click edit icon to modify account details
3. **Delete Account**: Click trash icon to remove account
4. **View Transactions**: See which account was used for each transaction

## Validation Rules

### Account Number
- Must be numeric
- Minimum 10 digits
- Must be unique per user

### Required Fields
- Account Name
- Account Number
- Bank Name
- Account Type

### Default Account
- Only one account can be default per user
- Setting a new default unsets the previous default

## Security Features

### User Isolation
- Users can only see and manage their own bank accounts
- Bank account ID is validated against user ID for all operations

### Data Validation
- Input sanitization for all user inputs
- SQL injection prevention with prepared statements
- XSS prevention with htmlspecialchars

### Transaction Security
- Bank account must belong to the user making the transaction
- Account must be active to be used in transactions

## Admin Features

### Transaction Management
- Admins can see which bank account was used for each transaction
- Bank account details are stored in transaction JSON for reference
- Payment processing can reference the correct bank account

## Error Handling

### Common Error Messages
- "Please fill in all required fields"
- "Please enter a valid account number (minimum 10 digits)"
- "This account number is already registered"
- "Please select a bank account for payment"
- "No Bank Account Found! You need to add a bank account to receive payments"

### Success Messages
- "Bank account added successfully"
- "Bank account updated successfully"
- "Bank account deleted successfully"
- "Default bank account updated successfully"

## Future Enhancements

### Potential Features
- Bank account verification system
- Multiple currency support
- Bank account templates for popular banks
- Export bank account details
- Bank account usage analytics
- Integration with payment gateways

### Technical Improvements
- Bank account number validation (Luhn algorithm)
- Bank name autocomplete
- Account number masking for security
- Bank account status tracking
- Audit trail for account changes 