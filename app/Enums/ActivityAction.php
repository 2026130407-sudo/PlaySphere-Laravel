<?php

namespace App\Enums;

/** Everything the activity log records. The value is stored, the label is shown. */
enum ActivityAction: string
{
    case Login = 'admin.login';
    case Logout = 'admin.logout';
    case AdminCreate = 'admin.create';
    case AdminUpdate = 'admin.update';
    case AdminBlock = 'admin.block';
    case AdminUnblock = 'admin.unblock';
    case PasswordReset = 'admin.password-reset';
    case PasswordChange = 'admin.password-change';
    case ArticleCreate = 'article.create';
    case ArticleUpdate = 'article.update';
    case ArticleSubmit = 'article.submit';
    case ArticleResubmit = 'article.resubmit';
    case ArticleReturn = 'article.return';
    case ArticleApprove = 'article.approve';
    case ArticlePublish = 'article.publish';
    case ArticleUnpublish = 'article.unpublish';
    case ArticleDelete = 'article.delete';
    case ArticleRestore = 'article.restore';
    case ArticlePdf = 'article.pdf';
    case ArticleListPdf = 'article.list-pdf';
    case ReportPdf = 'report.pdf';
    case CategoryCreate = 'category.create';
    case CategoryUpdate = 'category.update';
    case CategoryDelete = 'category.delete';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::AdminCreate => 'Account created',
            self::AdminUpdate => 'Account changed',
            self::AdminBlock => 'Account blocked',
            self::AdminUnblock => 'Account unblocked',
            self::PasswordReset => 'Password reset',
            self::PasswordChange => 'Own password changed',
            self::ArticleCreate => 'Article created',
            self::ArticleUpdate => 'Article edited',
            self::ArticleSubmit => 'Article submitted',
            self::ArticleResubmit => 'Article submitted again',
            self::ArticleReturn => 'Article returned for revision',
            self::ArticleApprove => 'Article approved',
            self::ArticlePublish => 'Article published',
            self::ArticleUnpublish => 'Article back to draft',
            self::ArticleDelete => 'Article moved to bin',
            self::ArticleRestore => 'Article restored',
            self::ArticlePdf => 'Article exported to PDF',
            self::ArticleListPdf => 'Article list exported to PDF',
            self::ReportPdf => 'Report exported to PDF',
            self::CategoryCreate => 'Category created',
            self::CategoryUpdate => 'Category renamed',
            self::CategoryDelete => 'Category deleted',
        };
    }
}
