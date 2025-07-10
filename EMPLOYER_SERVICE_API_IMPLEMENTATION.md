# Employer Service API Implementation

This document explains the implementation of the employer service API integration in the Lawsikho Assignment Portal API.

## Overview

The employer service API is integrated into the `SendUserDetailsToExternalApi` job to create an employer record in the employer microservice after a user is successfully created in the external job portal API.

## Configuration

Add the following environment variable to your `.env` file:

```env
EMPLOYER_SERVICE_API_URL=https://ats-microservice-employer-development.lawsikho.dev/api
```

## Implementation Details

### Location
- **File**: `Modules/User/Jobs/SendUserDetailsToExternalApi.php`
- **Method**: `handle()` method
- **Trigger**: After successful user creation in external job portal API

### API Endpoint
- **URL**: `{EMPLOYER_SERVICE_API_URL}/v1/employer/save_employee`
- **Method**: POST
- **Content-Type**: multipart/form-data

### Request Payload

The employer service API expects the following form data:

```php
[
    'email' => $user->email,
    'first_name' => $user->first_name,
    'last_name' => $user->last_name,
    'full_name' => $user->full_name,
    'country_code' => '+91',
    'phone' => $user->phone,
    'address' => '',
    'city' => '1',
    'state' => '1',
    'country' => '1',
    'pin' => '',
    'user_id' => $externalApiUserId, // From previous API response
    'company_name' => 'Lawsikho',
    'company_email' => 'abc@gmail.co.in',
    'company_country_code' => '+91',
    'company_phone' => '7001271223',
    'company_address' => 'Gurgaon, Delhi',
    'company_city' => '1',
    'company_state' => '1',
    'company_country' => '1',
    'company_pincode' => '721507',
    'industry' => 'IT',
    'team_size' => '1-10'
]
```

### Error Handling

- **Success**: Logs successful employer creation
- **Failure**: Logs error but doesn't throw exception (non-critical operation)
- **Timeout**: 30 seconds
- **Retry**: No retry for employer creation failures

### Logging

The implementation includes comprehensive logging:

1. **Request Logging**: Logs the API URL and payload being sent
2. **Response Logging**: Logs complete response details including status, headers, and body
3. **Success Logging**: Logs successful employer creation
4. **Error Logging**: Logs detailed error information for failures

### Flow

1. User is created in external job portal API
2. Third party ID is saved to `user_details` table
3. Employer creation API call is made with user data
4. Success/failure is logged appropriately
5. Job completes successfully regardless of employer creation result

## Security Notes

- The employer service API call is made using multipart form data
- Default values are used for company information
- The operation is non-critical and doesn't affect the main user creation flow
- All API calls are logged for debugging purposes

## Testing

To test the implementation:

1. Ensure the `EMPLOYER_SERVICE_API_URL` environment variable is set
2. Create a new user through the system
3. Check the logs for employer service API calls
4. Verify the employer is created in the employer microservice

## Dependencies

- Laravel HTTP Client for API calls
- Laravel Logging for comprehensive logging
- Database transaction for saving third party ID 