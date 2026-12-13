<?php

return [

    'ticket_status' => [
        'new' => 'جديدة',
        'open' => 'مفتوحة',
        'in_progress' => 'قيد المعالجة',
        'pending_user' => 'بانتظار المستخدم',
        'resolved' => 'تم الحل',
        'closed' => 'مغلقة',
    ],

    'ticket_priority' => [
        'low' => 'منخفضة',
        'medium' => 'متوسطة',
        'high' => 'عالية',
        'critical' => 'حرجة',
    ],

    'ticket_source' => [
        'web' => 'البوابة الإلكترونية',
        'email' => 'البريد الإلكتروني',
        'whatsapp' => 'واتساب',
        'agent' => 'سجّلها فني',
    ],

    'ticket_event' => [
        'created' => 'تم إنشاء التذكرة',
        'status_changed' => 'تم تغيير الحالة',
        'priority_changed' => 'تم تغيير الأولوية',
        'assigned' => 'تم تغيير الإسناد',
    ],

    'role' => [
        'requester' => 'موظف',
        'agent' => 'فني دعم',
        'admin' => 'مدير النظام',
    ],

];
