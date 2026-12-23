# Data retention and deletion

Retention durations require business approval before production. Restrict enquiry PII, private media and audit access. Record retention approvals and secure backups.

| Record | Default treatment | Authorized permanent action |
| --- | --- | --- |
| Administrator | Suspend or soft delete | Optional historical actors become null; memberships cascade. Remove expired reset tokens with the admins broker’s retention operation. Revoke the account’s sessions and purge expired or revoked registry entries under the approved retention schedule. |
| Recoverable content | Archive or soft delete | Check revisions and polymorphic placements; detach related services and remove owned sections before purging an owner when restricted by SQL. |
| Section/item/pivot | Remove placement or archive parent | Owned section items and placements cascade. Shared blocks require detachment before purge. |
| Campaign | Archive or soft delete | Detach/review activities before deleting referenced stages or purging the campaign. |
| Media | Archive, unpublish and revoke physical access as needed | Detach placements and handle managed files before registry purge. |
| Enquiries | Close/archive/soft delete | Authorized retention explicitly handles history before deletion; ordinary hard delete with history is restricted. |
| Revisions and audits | Append immutable projected data | Use a privileged retention operation. Historical audit subject IDs may remain as tombstones. |

Foreign-key actions apply to physical deletes. Polymorphic subject IDs use a checked alias and model validation at creation, but ordinary FKs cannot cover multiple target tables. Before a target purge, inspect related aliases and IDs, detach or retain rows per policy within the same transaction and check for orphans. Bulk SQL bypasses Eloquent checks. Limit access and perform reviewed writes.

Do not collect unnecessary sensitive fields or raw visitor IP. Administrator IP retention needs its own policy. Define approved expiry, legal holds and backup erasure before automating deletion.
