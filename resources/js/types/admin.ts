export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from?: number | null;
    to?: number | null;
    prev_page_url?: string | null;
    next_page_url?: string | null;
};

export type AdminContext = {
    id: number;
    name: string;
    roles: string[];
    permissions: string[];
    requiredTwoFactor: boolean;
    confirmedTwoFactor: boolean;
    unreadNotifications: number;
};

export type AdminPageProps = {
    admin?: AdminContext | null;
    adminStatus?: string | null;
    adminError?: string | null;
    adminWarnings?: string[];
};

export type SessionView = {
    reference: string;
    device: string;
    last_seen_at: string;
    current: boolean;
};

export type RichTextNode = {
    type: string;
    text?: string;
    href?: string;
    target?: string;
    rel?: string;
    media_asset_id?: number;
    alt?: string;
    src?: string | null;
    is_public?: boolean;
    children?: RichTextNode[];
};

export type MediaAssetSummary = {
    id: number;
    title: string;
    original_filename: string;
    visibility: string;
    asset_status: string;
    mime_type: string | null;
    width: number | null;
    height: number | null;
    alt_text?: string | null;
    caption?: string | null;
    thumbnail_url: string;
    public_url?: string | null;
};

export type MediaAssignmentView = {
    id: number;
    media_asset_id: number;
    collection_key: string;
    sort_order: number;
    alt_text_override: string | null;
    caption_override: string | null;
    asset: MediaAssetSummary | null;
};

export type EditorialContext = {
    type: string;
    id: number;
    status: string;
    published_at: string | null;
    lock_version: number;
    has_unpublished_changes: boolean;
    published_revision: {
        id: number;
        version_number: number;
        created_at: string | null;
    } | null;
    latest_review: {
        id: number;
        status: string;
        version_number: number | null;
        revision_id: number;
        submitted_by: string | null;
        reviewed_by: string | null;
        submission_notes: string | null;
        review_notes: string | null;
        submitted_at: string;
        reviewed_at: string | null;
        draft_moved_ahead: boolean;
    } | null;
    approved_revisions: Array<{
        review_id: number;
        revision_id: number;
        version_number: number | null;
        change_summary: string | null;
        approved_at: string | null;
    }>;
    active_schedule: {
        id: number;
        revision_id: number;
        version_number: number | null;
        scheduled_for: string;
        timezone: string;
    } | null;
    validation_issues: Array<{
        field: string;
        section: string | null;
        message: string;
    }>;
    eligible_reviewers: Array<{
        id: number;
        name: string;
    }>;
    can: {
        submit_review: boolean;
        approve_review: boolean;
        publish: boolean;
        direct_publish: boolean;
        schedule: boolean;
    };
};

export type FieldDiff = {
    field: string;
    label: string;
    status: 'added' | 'removed' | 'modified';
    is_rich_text: boolean;
    before: string;
    after: string;
};

export type MediaDiff = {
    collection_key: string;
    label: string;
    status: 'added' | 'removed' | 'replaced';
    before: Array<{
        id: number;
        title: string;
        filename: string;
        thumbnail_url: string | null;
        visibility: string;
    }>;
    after: Array<{
        id: number;
        title: string;
        filename: string;
        thumbnail_url: string | null;
        visibility: string;
    }>;
};

export type RevisionDiff = {
    from_label: string;
    to_label: string;
    from_schema_version: number;
    to_schema_version: number;
    summary: {
        attribute_changes: number;
        section_changes: number;
        media_changes: number;
        relationship_changes: number;
        seo_changes: number;
        total_changes: number;
    };
    attributes: FieldDiff[];
    sections: Array<{
        section_key: string;
        label: string;
        status: string;
        reordered: boolean;
        visibility_changed: boolean;
        before_order: number | null;
        after_order: number | null;
        before_enabled?: boolean;
        after_enabled?: boolean;
        field_changes: FieldDiff[];
        item_changes: Array<{
            index: number;
            status: string;
            label: string;
            field_changes: FieldDiff[];
            media_changes?: MediaDiff[];
        }>;
        media_changes: MediaDiff[];
    }>;
    media: MediaDiff[];
    relationships: Array<{
        relation: string;
        label: string;
        added_ids: number[];
        removed_ids: number[];
        before_ids: number[];
        after_ids: number[];
    }>;
    seo: FieldDiff[];
};
