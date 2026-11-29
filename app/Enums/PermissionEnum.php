<?php

namespace App\Enums;

enum PermissionEnum: string
{
    // DASHBOARD
    case DASHBOARD_VIEW = 'dashboard.view';
    case REPOSITORY_VIEW = 'repository.view';
    case DOCUMENTATION_VIEW = 'documentation.view';

    // FILE UPLOAD
    case FILE_UPLOAD_INDEX = 'file-upload.index';
    case FILE_UPLOAD_STORE = 'file-upload.store';

    // POSTS
    case POSTS_INDEX = 'posts.index';
    case POSTS_VIEW = 'posts.view';
    case POSTS_CREATE = 'posts.create';
    case POSTS_EDIT = 'posts.edit';
    case POSTS_DELETE = 'posts.delete';
    case POSTS_PUBLISH = 'posts.publish';

    // USERS
    case USERS_INDEX = 'users.index';
    case USERS_VIEW = 'users.view';
    case USERS_CREATE = 'users.create';
    case USERS_EDIT = 'users.edit';
    case USERS_DELETE = 'users.delete';

    // ROLES
    case ROLES_INDEX = 'roles.index';
    case ROLES_VIEW = 'roles.view';
    case ROLES_CREATE = 'roles.create';
    case ROLES_EDIT = 'roles.edit';
    case ROLES_DELETE = 'roles.delete';

    // PERMISSIONS (developer-defined, read-only — listing & export only)
    case PERMISSIONS_INDEX = 'permissions.index';
    case PERMISSIONS_EXPORT = 'permissions.export';

    // SETTINGS
    case SETTINGS_INDEX = 'settings.index';
    case SETTINGS_VIEW = 'settings.view';
    case SETTINGS_CREATE = 'settings.create';
    case SETTINGS_EDIT = 'settings.edit';
    case SETTINGS_DELETE = 'settings.delete';
    case SETTINGS_IMPORT = 'settings.import';
    case SETTINGS_EXPORT = 'settings.export';
    case SETTINGS_PRINT = 'settings.print';

    // MACHINE CATEGORIES
    case MACHINE_CATEGORIES_INDEX = 'machine-categories.index';
    case MACHINE_CATEGORIES_VIEW = 'machine-categories.view';
    case MACHINE_CATEGORIES_CREATE = 'machine-categories.create';
    case MACHINE_CATEGORIES_EDIT = 'machine-categories.edit';
    case MACHINE_CATEGORIES_DELETE = 'machine-categories.delete';

    // MACHINES
    case MACHINES_INDEX = 'machines.index';
    case MACHINES_VIEW = 'machines.view';
    case MACHINES_CREATE = 'machines.create';
    case MACHINES_EDIT = 'machines.edit';
    case MACHINES_DELETE = 'machines.delete';

    // PRODUCTS
    case PRODUCTS_INDEX = 'products.index';
    case PRODUCTS_VIEW = 'products.view';
    case PRODUCTS_CREATE = 'products.create';
    case PRODUCTS_EDIT = 'products.edit';
    case PRODUCTS_DELETE = 'products.delete';

    // VENDING REQUESTS
    case VENDING_REQUESTS_INDEX = 'vending-requests.index';
    case VENDING_REQUESTS_VIEW = 'vending-requests.view';
    case VENDING_REQUESTS_CREATE = 'vending-requests.create';
    case VENDING_REQUESTS_EDIT = 'vending-requests.edit';
    case VENDING_REQUESTS_DELETE = 'vending-requests.delete';

    // COFFEE SERVICE REQUESTS
    case COFFEE_SERVICE_REQUESTS_INDEX = 'coffee-service-requests.index';
    case COFFEE_SERVICE_REQUESTS_VIEW = 'coffee-service-requests.view';
    case COFFEE_SERVICE_REQUESTS_CREATE = 'coffee-service-requests.create';
    case COFFEE_SERVICE_REQUESTS_EDIT = 'coffee-service-requests.edit';
    case COFFEE_SERVICE_REQUESTS_DELETE = 'coffee-service-requests.delete';

    // HOME FAQS
    case HOME_FAQS_INDEX = 'home-faqs.index';
    case HOME_FAQS_CREATE = 'home-faqs.create';
    case HOME_FAQS_EDIT = 'home-faqs.edit';
    case HOME_FAQS_DELETE = 'home-faqs.delete';

    // ABOUT FAQS
    case ABOUT_FAQS_INDEX = 'about-faqs.index';
    case ABOUT_FAQS_CREATE = 'about-faqs.create';
    case ABOUT_FAQS_EDIT = 'about-faqs.edit';
    case ABOUT_FAQS_DELETE = 'about-faqs.delete';

    // REVIEWS
    case REVIEWS_INDEX = 'reviews.index';
    case REVIEWS_CREATE = 'reviews.create';
    case REVIEWS_EDIT = 'reviews.edit';
    case REVIEWS_DELETE = 'reviews.delete';

    // LEGAL PAGES
    case LEGAL_PAGES_INDEX = 'legal-pages.index';
    case LEGAL_PAGES_EDIT = 'legal-pages.edit';

    // MACHINE FAQS
    case MACHINE_FAQS_INDEX = 'machine-faqs.index';
    case MACHINE_FAQS_CREATE = 'machine-faqs.create';
    case MACHINE_FAQS_EDIT = 'machine-faqs.edit';
    case MACHINE_FAQS_DELETE = 'machine-faqs.delete';

    // OFFICE COFFEE FAQS
    case OFFICE_COFFEE_FAQS_INDEX = 'office-coffee-faqs.index';
    case OFFICE_COFFEE_FAQS_CREATE = 'office-coffee-faqs.create';
    case OFFICE_COFFEE_FAQS_EDIT = 'office-coffee-faqs.edit';
    case OFFICE_COFFEE_FAQS_DELETE = 'office-coffee-faqs.delete';

    // EMAIL NOTIFICATION SETTINGS
    case NOTIFICATION_SETTINGS_EDIT = 'notification-settings.edit';

    // MICRO MARKET FAQS
    case MICRO_MARKET_FAQS_INDEX = 'micro-market-faqs.index';
    case MICRO_MARKET_FAQS_CREATE = 'micro-market-faqs.create';
    case MICRO_MARKET_FAQS_EDIT = 'micro-market-faqs.edit';
    case MICRO_MARKET_FAQS_DELETE = 'micro-market-faqs.delete';

    // COFFEE MACHINES
    case COFFEE_MACHINES_INDEX = 'coffee-machines.index';
    case COFFEE_MACHINES_CREATE = 'coffee-machines.create';
    case COFFEE_MACHINES_EDIT = 'coffee-machines.edit';
    case COFFEE_MACHINES_DELETE = 'coffee-machines.delete';

    // COFFEE TYPES
    case COFFEE_TYPES_INDEX = 'coffee-types.index';
    case COFFEE_TYPES_CREATE = 'coffee-types.create';
    case COFFEE_TYPES_EDIT = 'coffee-types.edit';
    case COFFEE_TYPES_DELETE = 'coffee-types.delete';

    // ARTICLES
    case ARTICLES_INDEX = 'articles.index';
    case ARTICLES_CREATE = 'articles.create';
    case ARTICLES_EDIT = 'articles.edit';
    case ARTICLES_DELETE = 'articles.delete';

    // CITIES
    case CITIES_INDEX = 'cities.index';
    case CITIES_CREATE = 'cities.create';
    case CITIES_EDIT = 'cities.edit';
    case CITIES_DELETE = 'cities.delete';
    case CITIES_IMPORT = 'cities.import';

    // LOCATION TYPES
    case LOCATION_TYPES_INDEX = 'location-types.index';
    case LOCATION_TYPES_CREATE = 'location-types.create';
    case LOCATION_TYPES_EDIT = 'location-types.edit';
    case LOCATION_TYPES_DELETE = 'location-types.delete';

    // HERO SECTION (home page hero)
    case HERO_SECTION_EDIT = 'hero-section.edit';

    // ROUTE LISTINGS (established locations & routes for sale)
    case ROUTE_LISTINGS_INDEX = 'route-listings.index';
    case ROUTE_LISTINGS_CREATE = 'route-listings.create';
    case ROUTE_LISTINGS_EDIT = 'route-listings.edit';
    case ROUTE_LISTINGS_DELETE = 'route-listings.delete';

    // ROUTE INQUIRIES (member inquiries about route listings)
    case ROUTE_INQUIRIES_INDEX = 'route-inquiries.index';
    case ROUTE_INQUIRIES_VIEW = 'route-inquiries.view';
    case ROUTE_INQUIRIES_EDIT = 'route-inquiries.edit';

    // LEAD ISSUES (operators sending purchased leads back to the admin)
    case LEAD_ISSUES_INDEX = 'lead-issues.index';
    case LEAD_ISSUES_VIEW = 'lead-issues.view';
    case LEAD_ISSUES_EDIT = 'lead-issues.edit';
    case LEAD_ISSUES_REFUND = 'lead-issues.refund';

    // OPERATOR SMS
    case OPERATOR_SMS_INDEX = 'operator-sms.index';
    case OPERATOR_SMS_SEND = 'operator-sms.send';

    // TWILIO SETTINGS (SMS credentials edited by the admin)
    case TWILIO_SETTINGS_EDIT = 'twilio-settings.edit';

    // CONTACT MESSAGES
    case CONTACT_MESSAGES_INDEX = 'contact-messages.index';
    case CONTACT_MESSAGES_VIEW = 'contact-messages.view';
    case CONTACT_MESSAGES_EDIT = 'contact-messages.edit';
    case CONTACT_MESSAGES_DELETE = 'contact-messages.delete';

    // PAYMENTS (lead + membership history; refunds deferred)
    case PAYMENTS_INDEX = 'payments.index';

    // MEMBERSHIP SETTINGS
    case MEMBERSHIP_SETTINGS_EDIT = 'membership-settings.edit';

    // PAYMENT SETTINGS (Square credentials edited by the admin)
    case PAYMENT_SETTINGS_EDIT = 'payment-settings.edit';

    // -------------------------------------------------------------------------
    // group() — returns the display group for the `group` DB column.
    // Used by PermissionSeeder and the role management UI (grouped checkboxes).
    // -------------------------------------------------------------------------
    public function group(): string
    {
        return match ($this) {
            self::DASHBOARD_VIEW,
            self::REPOSITORY_VIEW,
            self::DOCUMENTATION_VIEW => 'Dashboard',

            self::FILE_UPLOAD_INDEX,
            self::FILE_UPLOAD_STORE => 'File Upload',

            self::POSTS_INDEX,
            self::POSTS_VIEW,
            self::POSTS_CREATE,
            self::POSTS_EDIT,
            self::POSTS_DELETE,
            self::POSTS_PUBLISH => 'Posts',

            self::USERS_INDEX,
            self::USERS_VIEW,
            self::USERS_CREATE,
            self::USERS_EDIT,
            self::USERS_DELETE => 'Users',

            self::ROLES_INDEX,
            self::ROLES_VIEW,
            self::ROLES_CREATE,
            self::ROLES_EDIT,
            self::ROLES_DELETE => 'Roles',

            self::PERMISSIONS_INDEX,
            self::PERMISSIONS_EXPORT => 'Permissions',

            self::SETTINGS_INDEX,
            self::SETTINGS_VIEW,
            self::SETTINGS_CREATE,
            self::SETTINGS_EDIT,
            self::SETTINGS_DELETE,
            self::SETTINGS_IMPORT,
            self::SETTINGS_EXPORT,
            self::SETTINGS_PRINT => 'Settings',

            self::MACHINE_CATEGORIES_INDEX,
            self::MACHINE_CATEGORIES_VIEW,
            self::MACHINE_CATEGORIES_CREATE,
            self::MACHINE_CATEGORIES_EDIT,
            self::MACHINE_CATEGORIES_DELETE => 'Machine Categories',

            self::MACHINES_INDEX,
            self::MACHINES_VIEW,
            self::MACHINES_CREATE,
            self::MACHINES_EDIT,
            self::MACHINES_DELETE => 'Machines',

            self::PRODUCTS_INDEX,
            self::PRODUCTS_VIEW,
            self::PRODUCTS_CREATE,
            self::PRODUCTS_EDIT,
            self::PRODUCTS_DELETE => 'Products',

            self::VENDING_REQUESTS_INDEX,
            self::VENDING_REQUESTS_VIEW,
            self::VENDING_REQUESTS_CREATE,
            self::VENDING_REQUESTS_EDIT,
            self::VENDING_REQUESTS_DELETE => 'Vending Requests',

            self::COFFEE_SERVICE_REQUESTS_INDEX,
            self::COFFEE_SERVICE_REQUESTS_VIEW,
            self::COFFEE_SERVICE_REQUESTS_CREATE,
            self::COFFEE_SERVICE_REQUESTS_EDIT,
            self::COFFEE_SERVICE_REQUESTS_DELETE => 'Coffee Service Requests',

            self::HOME_FAQS_INDEX,
            self::HOME_FAQS_CREATE,
            self::HOME_FAQS_EDIT,
            self::HOME_FAQS_DELETE => 'Home FAQs',

            self::ABOUT_FAQS_INDEX,
            self::ABOUT_FAQS_CREATE,
            self::ABOUT_FAQS_EDIT,
            self::ABOUT_FAQS_DELETE => 'About FAQs',

            self::REVIEWS_INDEX,
            self::REVIEWS_CREATE,
            self::REVIEWS_EDIT,
            self::REVIEWS_DELETE => 'Reviews',

            self::LEGAL_PAGES_INDEX,
            self::LEGAL_PAGES_EDIT => 'Legal Pages',

            self::MACHINE_FAQS_INDEX,
            self::MACHINE_FAQS_CREATE,
            self::MACHINE_FAQS_EDIT,
            self::MACHINE_FAQS_DELETE => 'Machine FAQs',

            self::OFFICE_COFFEE_FAQS_INDEX,
            self::OFFICE_COFFEE_FAQS_CREATE,
            self::OFFICE_COFFEE_FAQS_EDIT,
            self::OFFICE_COFFEE_FAQS_DELETE => 'Office Coffee FAQs',

            self::NOTIFICATION_SETTINGS_EDIT => 'Email Notification Settings',

            self::MICRO_MARKET_FAQS_INDEX,
            self::MICRO_MARKET_FAQS_CREATE,
            self::MICRO_MARKET_FAQS_EDIT,
            self::MICRO_MARKET_FAQS_DELETE => 'Micro Market FAQs',

            self::COFFEE_MACHINES_INDEX,
            self::COFFEE_MACHINES_CREATE,
            self::COFFEE_MACHINES_EDIT,
            self::COFFEE_MACHINES_DELETE => 'Coffee Machines',

            self::COFFEE_TYPES_INDEX,
            self::COFFEE_TYPES_CREATE,
            self::COFFEE_TYPES_EDIT,
            self::COFFEE_TYPES_DELETE => 'Coffee Types',

            self::ARTICLES_INDEX,
            self::ARTICLES_CREATE,
            self::ARTICLES_EDIT,
            self::ARTICLES_DELETE => 'Articles',

            self::CITIES_INDEX,
            self::CITIES_CREATE,
            self::CITIES_EDIT,
            self::CITIES_DELETE,
            self::CITIES_IMPORT => 'Cities',

            self::LOCATION_TYPES_INDEX,
            self::LOCATION_TYPES_CREATE,
            self::LOCATION_TYPES_EDIT,
            self::LOCATION_TYPES_DELETE => 'Location Types',

            self::HERO_SECTION_EDIT => 'Hero Section',

            self::ROUTE_LISTINGS_INDEX,
            self::ROUTE_LISTINGS_CREATE,
            self::ROUTE_LISTINGS_EDIT,
            self::ROUTE_LISTINGS_DELETE => 'Route Listings',

            self::ROUTE_INQUIRIES_INDEX,
            self::ROUTE_INQUIRIES_VIEW,
            self::ROUTE_INQUIRIES_EDIT => 'Route Inquiries',

            self::LEAD_ISSUES_INDEX,
            self::LEAD_ISSUES_VIEW,
            self::LEAD_ISSUES_EDIT,
            self::LEAD_ISSUES_REFUND => 'Lead Issues',

            self::OPERATOR_SMS_INDEX,
            self::OPERATOR_SMS_SEND => 'Operator SMS',

            self::TWILIO_SETTINGS_EDIT => 'Twilio Settings',

            self::CONTACT_MESSAGES_INDEX,
            self::CONTACT_MESSAGES_VIEW,
            self::CONTACT_MESSAGES_EDIT,
            self::CONTACT_MESSAGES_DELETE => 'Contact Messages',

            self::PAYMENTS_INDEX => 'Payments',

            self::MEMBERSHIP_SETTINGS_EDIT => 'Membership Settings',

            self::PAYMENT_SETTINGS_EDIT => 'Payment Settings',
        };
    }

    // -------------------------------------------------------------------------
    // guard() — returns the guard name for this permission.
    // Change to 'api' for Passport API-only apps.
    // -------------------------------------------------------------------------
    public function guard(): string
    {
        return GuardEnum::WEB->value; // change to 'api' for Passport
    }
}
