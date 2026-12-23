# Media architecture

Spatie owns the media table and managed-file metadata. MediaAsset is the reusable editorial and inventory identity with the media-asset morph alias. Registry metadata covers source filename, observed dimensions, source checksum, rights, alt text, visibility and lifecycle. File and conversion metadata belongs to Spatie. No absolute source-machine path is recorded.

Media assignments store the target alias and ID with a restrictive asset FK. Use placement-specific alt text/caption and optional configuration. Hero, mobile hero, card, featured, logo, video, poster, thumbnail and avatar are singletons. Gallery, supporting documents, artwork and press are repeatable. Folder hierarchy is deferred because this inventory uses categories.

Pending entries are private and have no package rows. Public URL resolution requires an active public non-deleted asset, a managed package record on the public disk and a present file. The original collection defaults to private local storage. A change to the visibility flag alone cannot revoke an existing public file URL. Verify storage and revoke access when changing file visibility.

Asset purging is blocked while placements, SEO references, settings references or managed files remain. Soft deletion preserves attachments. Bulk physical import, validation, conversions and storage integration belong to 09H.
