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
    case GameCreate = 'game.create';
    case GameUpdate = 'game.update';
    case GameUrl = 'game.url';
    case GameUpload = 'game.upload';
    case GameUploadRefused = 'game.upload-refused';
    case GameVersion = 'game.version';
    case GameVersionRemove = 'game.version-remove';
    case GamePreview = 'game.preview';
    case GameDraft = 'game.draft';
    case GamePublish = 'game.publish';
    case GameUnpublish = 'game.unpublish';
    case GameArchive = 'game.archive';
    case GameRestore = 'game.restore';
    case GameDelete = 'game.delete';
    case GameRewards = 'game.rewards';
    case GameCategoryCreate = 'game-category.create';
    case GameCategoryUpdate = 'game-category.update';
    case GameCategoryDelete = 'game-category.delete';
    case GameProviderCreate = 'game-provider.create';
    case GameProviderUpdate = 'game-provider.update';
    case GameProviderDelete = 'game-provider.delete';

    /** The entries on the page "Game activity". */
    public static function games(): array
    {
        return array_values(array_filter(self::cases(), fn (self $action) => str_starts_with($action->value, 'game')));
    }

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
            self::GameCreate => 'Game created',
            self::GameUpdate => 'Game edited',
            self::GameUrl => 'Game address changed',
            self::GameUpload => 'Game ZIP file accepted',
            self::GameUploadRefused => 'Game ZIP file refused',
            self::GameVersion => 'Game version activated',
            self::GameVersionRemove => 'Game version deleted',
            self::GamePreview => 'Game previewed',
            self::GameDraft => 'Game saved as draft',
            self::GamePublish => 'Game published',
            self::GameUnpublish => 'Game unpublished',
            self::GameArchive => 'Game archived',
            self::GameRestore => 'Game restored',
            self::GameDelete => 'Game deleted',
            self::GameRewards => 'Game rewards changed',
            self::GameCategoryCreate => 'Game category created',
            self::GameCategoryUpdate => 'Game category renamed',
            self::GameCategoryDelete => 'Game category deleted',
            self::GameProviderCreate => 'Game website approved',
            self::GameProviderUpdate => 'Game website changed',
            self::GameProviderDelete => 'Game website removed',
        };
    }
}
