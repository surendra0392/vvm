import { Link, useForm } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

export default function MediaUploadPage({
    folders,
    allowedExtensions,
}: {
    folders: Array<{ id: number; name: string; slug: string }>;
    allowedExtensions: string[];
}) {
    const form = useForm<{
        files: File[];
        title: string;
        alt_text: string;
        caption: string;
        media_folder_id: string;
        visibility: string;
    }>({
        files: [],
        title: '',
        alt_text: '',
        caption: '',
        media_folder_id: '',
        visibility: 'private',
    });

    return (
        <AdminShell
            title="Upload Media Assets"
            subtitle="All originals are stored privately with server-side MIME/magic-byte verification. SVG and executable files are strictly blocked."
            breadcrumbs={[
                { label: 'Media Library', href: '/admin/media' },
                { label: 'Upload' },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href="/admin/media">Back to Library</Link>
                </Button>
            }
        >
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post('/admin/media/upload', {
                        forceFormData: true,
                    });
                }}
                className="max-w-2xl space-y-5 rounded-xl border border-border bg-card p-6"
            >
                <div className="grid gap-2">
                    <Label htmlFor="upload-files">
                        Select Files (Max 10 files, 25 MB each)
                    </Label>
                    <input
                        id="upload-files"
                        type="file"
                        multiple
                        required
                        onChange={(e) =>
                            form.setData(
                                'files',
                                e.target.files
                                    ? Array.from(e.target.files)
                                    : [],
                            )
                        }
                        className="rounded-lg border border-dashed border-input bg-background p-4 text-sm"
                    />
                    <p className="text-xs text-muted-foreground">
                        Allowed extensions:{' '}
                        <code>{allowedExtensions.join(', ')}</code>
                    </p>
                    {form.errors.files ? (
                        <p className="text-xs text-error">
                            {form.errors.files}
                        </p>
                    ) : null}
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="upload-visibility">Visibility</Label>
                        <select
                            id="upload-visibility"
                            value={form.data.visibility}
                            onChange={(e) =>
                                form.setData('visibility', e.target.value)
                            }
                            className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                        >
                            <option value="private">
                                Private (CRM, confidential, internal)
                            </option>
                            <option value="public">
                                Public (Website delivery eligible)
                            </option>
                        </select>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="upload-folder">Folder</Label>
                        <select
                            id="upload-folder"
                            value={form.data.media_folder_id}
                            onChange={(e) =>
                                form.setData('media_folder_id', e.target.value)
                            }
                            className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                        >
                            <option value="">Unfiled</option>
                            {folders.map((f) => (
                                <option key={f.id} value={f.id}>
                                    {f.name}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <Field
                    label="Title (optional, applied to single upload)"
                    value={form.data.title}
                    onChange={(e) => form.setData('title', e.target.value)}
                />
                <Field
                    label="Alternative Text (for accessibility)"
                    value={form.data.alt_text}
                    onChange={(e) => form.setData('alt_text', e.target.value)}
                />
                <Field
                    label="Caption"
                    value={form.data.caption}
                    onChange={(e) => form.setData('caption', e.target.value)}
                />

                <div className="flex justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link href="/admin/media">Cancel</Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={
                            form.processing || form.data.files.length === 0
                        }
                    >
                        <Upload size={15} aria-hidden />
                        {form.processing
                            ? 'Validating & Uploading...'
                            : 'Upload & Process'}
                    </Button>
                </div>
            </form>
        </AdminShell>
    );
}
