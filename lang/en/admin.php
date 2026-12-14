<?php

return [

    'nav' => [
        'group' => 'Administration',
        'users' => 'Users',
        'categories' => 'Categories',
        'departments' => 'Departments',
        'sla_policies' => 'SLA policies',
    ],

    'common' => [
        'add' => 'Add',
        'edit' => 'Edit',
        'save' => 'Save',
        'delete' => 'Delete',
        'actions' => 'Actions',
        'saved' => 'Changes saved.',
        'deleted' => 'Deleted.',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'name_ar' => 'Name (Arabic)',
        'name_en' => 'Name (English)',
        'in_use' => 'This item is in use and cannot be deleted. Deactivate it instead.',
        'in_use_department' => 'This department still has users and cannot be deleted.',
        'empty' => 'Nothing here yet.',
    ],

    'users' => [
        'heading' => 'Users',
        'subheading' => 'Create accounts, assign roles and deactivate people who have left. Users are never deleted, so their tickets and history stay intact.',
        'add' => 'Add user',
        'edit' => 'Edit user',
        'search' => 'Search by name or email',
        'role_all' => 'All roles',
        'status_all' => 'All users',
        'name' => 'Name',
        'email' => 'Email',
        'role' => 'Role',
        'department' => 'Department',
        'no_department' => 'No department',
        'language' => 'Language',
        'status' => 'Status',
        'you' => 'You',
        'created' => 'Account created. A link to choose a password was emailed to :email.',
        'send_link' => 'Send password link',
        'link_sent' => 'A password link was emailed to :email.',
        'deactivate' => 'Deactivate',
        'reactivate' => 'Reactivate',
        'deactivated' => ':name has been deactivated. :count open ticket(s) were returned to the queue.',
        'reactivated' => ':name can sign in again.',
        'role_locked' => 'You cannot change your own role.',
        'confirm_deactivate' => 'Deactivate :name? They will be signed out and their open tickets returned to the queue.',
    ],

    'categories' => [
        'heading' => 'Categories',
        'subheading' => 'Requesters choose a category for each ticket; it sets the starting priority.',
        'add' => 'Add category',
        'edit' => 'Edit category',
        'default_priority' => 'Default priority',
        'tickets' => 'Tickets',
        'is_active' => 'Offered to requesters',
    ],

    'departments' => [
        'heading' => 'Departments',
        'subheading' => 'The organisational units users belong to.',
        'add' => 'Add department',
        'edit' => 'Edit department',
        'users' => 'Users',
    ],

    'sla' => [
        'heading' => 'SLA policies',
        'subheading' => 'Target times per priority, measured 24/7 from when a ticket is created. Changes apply to new tickets and to priority changes.',
        'edit' => 'Edit SLA policy',
        'priority' => 'Priority',
        'response' => 'First response within',
        'resolution' => 'Resolution within',
        'response_minutes' => 'First response (minutes)',
        'resolution_minutes' => 'Resolution (minutes)',
        'not_set' => 'Not set',
    ],

    'create_admin' => [
        'name' => 'Full name',
        'email' => 'Email address',
        'created' => 'Administrator created. A link to choose a password was emailed to :email.',
        'mail_log' => 'MAIL_MAILER is "log": the email was written to storage/logs/laravel.log instead of being sent.',
    ],

];
