<?php

return [

    'mail' => [
        'greeting' => 'مرحبًا!',
        'greeting_name' => 'مرحبًا :name،',
        'error_greeting' => 'عذرًا!',
        'salutation' => 'مع التحية،',
        'rights' => 'جميع الحقوق محفوظة.',
        'trouble_clicking' => 'إذا لم يعمل زر «:actionText»، انسخ الرابط التالي والصقه في المتصفح:',
        'view_ticket' => 'عرض التذكرة',
    ],

    'status_changed' => [
        'subject' => '[:reference] أصبحت حالة تذكرتك: :status',
        'line' => 'تغيّرت حالة تذكرتك «:subject» من «:from» إلى «:to».',
        'resolved_hint' => 'إذا لم تُحل المشكلة، يمكنك إعادة فتح التذكرة من صفحتها خلال :days أيام.',
        'closed_automatically' => 'أُغلقت التذكرة تلقائيًا بعد :days أيام من حلّها.',
    ],

    'commented' => [
        'subject' => '[:reference] رد جديد على تذكرتك',
        'line' => 'ردّ :author على تذكرتك «:subject».',
    ],

    'assigned' => [
        'subject' => '[:reference] أُسندت إليك تذكرة',
        'line' => 'أسند :actor إليك التذكرة «:subject».',
        'details' => 'الأولوية: :priority. موعد الحل: :due.',
        'due_none' => 'غير محدد',
    ],

];
