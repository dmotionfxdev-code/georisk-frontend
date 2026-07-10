<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's identity.value_objects.PermissionCode
 * (Release v1.2). Never hand-derive a permission string in a Blade template
 * or a Livewire property — go through this enum so a typo fails to compile
 * instead of silently failing open or closed (Wave 0 spec §6).
 */
enum PermissionCode: string
{
    // --- Identity ---
    case TenantManage = 'tenant:manage';
    case UserInvite = 'user:invite';
    case UserManageRole = 'user:manage_role';
    case UserManageStatus = 'user:manage_status';
    case UserView = 'user:view';
    case RoleView = 'role:view';

    // --- Assessment ---
    case AssessmentView = 'assessment:view';
    case AssessmentManage = 'assessment:manage';
    case AssessmentArchive = 'assessment:archive';
    case AssessmentCancel = 'assessment:cancel';

    // --- Workflow Engine ---
    case WorkflowTemplateManage = 'workflow_template:manage';
    case WorkflowTemplateView = 'workflow_template:view';

    // --- Validation ---
    case ValidationView = 'validation:view';
    case ValidationManage = 'validation:manage';

    // --- Data Acquisition ---
    case DatasetView = 'dataset:view';
    case DatasetManage = 'dataset:manage';

    // --- Notification & Early Warning ---
    case AlertRuleView = 'alert_rule:view';
    case AlertRuleManage = 'alert_rule:manage';
    case NotificationSubscriptionView = 'notification_subscription:view';
    case NotificationSubscriptionManage = 'notification_subscription:manage';
    case NotificationView = 'notification:view';
    case NotificationManage = 'notification:manage';

    // --- Dashboard ---
    case DashboardView = 'dashboard:view';
}
