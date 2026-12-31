<?php

use App\Modules\Administration\AdministrationServiceProvider;
use App\Modules\Ai\AiServiceProvider;
use App\Modules\Analytics\AnalyticsServiceProvider;
use App\Modules\Assessment\AssessmentServiceProvider;
use App\Modules\Conversation\ConversationServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Learning\LearningServiceProvider;
use App\Modules\Notification\NotificationServiceProvider;
use App\Modules\Payment\PaymentServiceProvider;
use App\Modules\Subscription\SubscriptionServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    IdentityServiceProvider::class,
    SubscriptionServiceProvider::class,
    PaymentServiceProvider::class,
    NotificationServiceProvider::class,
    AiServiceProvider::class,
    LearningServiceProvider::class,
    AssessmentServiceProvider::class,
    ConversationServiceProvider::class,
    AnalyticsServiceProvider::class,
    AdministrationServiceProvider::class,
];
