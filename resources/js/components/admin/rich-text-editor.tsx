import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Underline from '@tiptap/extension-underline';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    Heading4,
    Image as ImageIcon,
    Italic,
    Link2,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    RemoveFormatting,
    Underline as UnderlineIcon,
    Undo2,
    Unlink,
} from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import { MediaPickerModal } from '@/components/admin/media-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

const GovernedImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            'data-media-asset-id': {
                default: null,
                parseHTML: (el: HTMLElement) =>
                    el.getAttribute('data-media-asset-id'),
                renderHTML: (attrs: Record<string, unknown>) =>
                    attrs['data-media-asset-id']
                        ? {
                              'data-media-asset-id': String(
                                  attrs['data-media-asset-id'],
                              ),
                          }
                        : {},
            },
        };
    },
});

function isSafeHref(raw: string): boolean {
    const href = raw.trim();
    if (!href) return false;
    if (href.startsWith('/') && !href.startsWith('//')) return true;
    if (href.startsWith('#')) return /^#[A-Za-z0-9\-_]+$/.test(href);
    if (href.startsWith('mailto:') || href.startsWith('tel:')) return true;
    try {
        const parsed = new URL(href);
        return parsed.protocol === 'https:';
    } catch {
        return false;
    }
}

function ToolbarBtn({
    active,
    disabled,
    label,
    onClick,
    children,
}: {
    active?: boolean;
    disabled?: boolean;
    label: string;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            aria-pressed={active}
            title={label}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'inline-flex h-8 min-w-8 items-center justify-center rounded px-2 text-xs font-medium transition focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#71511d] disabled:opacity-40',
                active
                    ? 'bg-obsidian text-primary'
                    : 'text-foreground hover:bg-muted',
            )}
        >
            {children}
        </button>
    );
}

export default function RichTextEditor({
    label,
    value,
    onChange,
    error,
    allowImages = true,
    minHeightClass = 'min-h-40',
    disabled = false,
}: {
    label: string;
    value: string;
    onChange: (html: string) => void;
    error?: string;
    allowImages?: boolean;
    minHeightClass?: string;
    disabled?: boolean;
}) {
    const labelId = useId();
    const [mediaOpen, setMediaOpen] = useState(false);
    const [linkOpen, setLinkOpen] = useState(false);
    const [linkUrl, setLinkUrl] = useState('');
    const [linkError, setLinkError] = useState<string | null>(null);

    const editor = useEditor({
        immediatelyRender: false,
        editable: !disabled,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3, 4] },
                codeBlock: false,
                code: false,
            }),
            Underline,
            Link.configure({
                openOnClick: false,
                autolink: false,
                validate: (href) => isSafeHref(href),
                HTMLAttributes: {
                    class: 'underline text-[#71511d]',
                },
            }),
            GovernedImage.configure({
                allowBase64: false,
                HTMLAttributes: {
                    class: 'my-3 max-h-80 rounded-lg border border-border object-contain',
                },
            }),
        ],
        content: value || '',
        onUpdate: ({ editor: instance }) => {
            onChange(instance.getHTML());
        },
        editorProps: {
            attributes: {
                'aria-labelledby': labelId,
                class: cn(
                    'prose prose-sm max-w-none px-4 py-3 text-sm text-foreground focus:outline-none [&_h2]:font-heading [&_h2]:text-xl [&_h2]:font-semibold [&_h3]:font-heading [&_h3]:text-lg [&_h3]:font-semibold [&_h4]:font-heading [&_h4]:text-base [&_h4]:font-semibold [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_blockquote]:border-l-2 [&_blockquote]:border-primary [&_blockquote]:pl-3 [&_blockquote]:italic',
                    minHeightClass,
                ),
            },
        },
    });

    useEffect(() => {
        if (!editor) return;
        const current = editor.getHTML();
        const incoming = value || '';
        if (current !== incoming && incoming !== '<p></p>') {
            editor.commands.setContent(incoming, { emitUpdate: false });
        }
    }, [editor, value]);

    const applyLink = () => {
        if (!editor) return;
        const trimmed = linkUrl.trim();
        if (!trimmed) {
            editor.chain().focus().unsetLink().run();
            setLinkOpen(false);
            setLinkError(null);
            return;
        }
        if (!isSafeHref(trimmed)) {
            setLinkError(
                'Use an internal path (/...), anchor (#...), https:// URL, mailto:, or tel: link.',
            );
            return;
        }
        const isExternal = trimmed.startsWith('https://');
        editor
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({
                href: trimmed,
                target: isExternal ? '_blank' : undefined,
                rel: isExternal ? 'noopener noreferrer' : undefined,
            })
            .run();
        setLinkOpen(false);
        setLinkError(null);
        setLinkUrl('');
    };

    return (
        <div className="grid min-w-0 gap-2">
            <Label id={labelId} className="text-foreground">
                {label}
            </Label>

            <div
                className={cn(
                    'overflow-hidden rounded-lg border bg-card',
                    error ? 'border-error' : 'border-input',
                )}
            >
                <div
                    role="toolbar"
                    aria-label={`${label} formatting toolbar`}
                    className="flex flex-wrap items-center gap-0.5 border-b border-border bg-background px-2 py-1.5"
                >
                    <ToolbarBtn
                        label="Paragraph"
                        active={editor?.isActive('paragraph')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().setParagraph().run()
                        }
                    >
                        P
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Heading 2"
                        active={editor?.isActive('heading', { level: 2 })}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor
                                ?.chain()
                                .focus()
                                .toggleHeading({ level: 2 })
                                .run()
                        }
                    >
                        <Heading2 size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Heading 3"
                        active={editor?.isActive('heading', { level: 3 })}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor
                                ?.chain()
                                .focus()
                                .toggleHeading({ level: 3 })
                                .run()
                        }
                    >
                        <Heading3 size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Heading 4"
                        active={editor?.isActive('heading', { level: 4 })}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor
                                ?.chain()
                                .focus()
                                .toggleHeading({ level: 4 })
                                .run()
                        }
                    >
                        <Heading4 size={15} aria-hidden />
                    </ToolbarBtn>

                    <span className="mx-1 h-5 w-px bg-border" aria-hidden />

                    <ToolbarBtn
                        label="Bold"
                        active={editor?.isActive('bold')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleBold().run()
                        }
                    >
                        <Bold size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Italic"
                        active={editor?.isActive('italic')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleItalic().run()
                        }
                    >
                        <Italic size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Underline"
                        active={editor?.isActive('underline')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleUnderline().run()
                        }
                    >
                        <UnderlineIcon size={15} aria-hidden />
                    </ToolbarBtn>

                    <span className="mx-1 h-5 w-px bg-border" aria-hidden />

                    <ToolbarBtn
                        label="Bulleted list"
                        active={editor?.isActive('bulletList')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleBulletList().run()
                        }
                    >
                        <List size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Numbered list"
                        active={editor?.isActive('orderedList')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleOrderedList().run()
                        }
                    >
                        <ListOrdered size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Blockquote"
                        active={editor?.isActive('blockquote')}
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().toggleBlockquote().run()
                        }
                    >
                        <Quote size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Horizontal rule"
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor?.chain().focus().setHorizontalRule().run()
                        }
                    >
                        <Minus size={15} aria-hidden />
                    </ToolbarBtn>

                    <span className="mx-1 h-5 w-px bg-border" aria-hidden />

                    <ToolbarBtn
                        label="Insert or edit hyperlink"
                        active={editor?.isActive('link') || linkOpen}
                        disabled={!editor || disabled}
                        onClick={() => {
                            const existing =
                                (editor?.getAttributes('link')?.href as
                                    string | undefined) ?? '';
                            setLinkUrl(existing);
                            setLinkError(null);
                            setLinkOpen((prev) => !prev);
                        }}
                    >
                        <Link2 size={15} aria-hidden />
                    </ToolbarBtn>
                    {editor?.isActive('link') ? (
                        <ToolbarBtn
                            label="Remove hyperlink"
                            disabled={disabled}
                            onClick={() =>
                                editor.chain().focus().unsetLink().run()
                            }
                        >
                            <Unlink size={15} aria-hidden />
                        </ToolbarBtn>
                    ) : null}

                    {allowImages ? (
                        <ToolbarBtn
                            label="Insert media from library"
                            disabled={!editor || disabled}
                            onClick={() => setMediaOpen(true)}
                        >
                            <ImageIcon size={15} aria-hidden />
                        </ToolbarBtn>
                    ) : null}

                    <span className="mx-1 h-5 w-px bg-border" aria-hidden />

                    <ToolbarBtn
                        label="Clear formatting"
                        disabled={!editor || disabled}
                        onClick={() =>
                            editor
                                ?.chain()
                                .focus()
                                .clearNodes()
                                .unsetAllMarks()
                                .run()
                        }
                    >
                        <RemoveFormatting size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Undo"
                        disabled={!editor?.can().undo() || disabled}
                        onClick={() => editor?.chain().focus().undo().run()}
                    >
                        <Undo2 size={15} aria-hidden />
                    </ToolbarBtn>
                    <ToolbarBtn
                        label="Redo"
                        disabled={!editor?.can().redo() || disabled}
                        onClick={() => editor?.chain().focus().redo().run()}
                    >
                        <Redo2 size={15} aria-hidden />
                    </ToolbarBtn>
                </div>

                {linkOpen ? (
                    <div className="flex flex-wrap items-center gap-2 border-b border-border bg-secondary/40 px-3 py-2">
                        <Input
                            aria-label="Safe hyperlink destination"
                            value={linkUrl}
                            onChange={(e) => setLinkUrl(e.target.value)}
                            placeholder="/services, https://..., mailto:..., tel:..."
                            className="h-8 min-w-52 flex-1 bg-card text-xs"
                        />
                        <Button type="button" size="sm" onClick={applyLink}>
                            Apply Link
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setLinkOpen(false)}
                        >
                            Cancel
                        </Button>
                        {linkError ? (
                            <p className="w-full text-xs text-error">
                                {linkError}
                            </p>
                        ) : null}
                    </div>
                ) : null}

                <EditorContent editor={editor} />
            </div>

            {error ? (
                <p role="alert" className="text-sm text-error">
                    {error}
                </p>
            ) : null}

            {allowImages ? (
                <MediaPickerModal
                    open={mediaOpen}
                    onClose={() => setMediaOpen(false)}
                    mimePrefix="image/"
                    visibilityFilter="public"
                    title="Insert Governed Public Image"
                    onSelect={(assets) => {
                        const asset = assets[0];
                        if (!asset || !editor) return;
                        editor
                            .chain()
                            .focus()
                            .setImage({
                                src: asset.public_url ?? asset.thumbnail_url,
                                alt: asset.alt_text || asset.title,
                                ...({
                                    'data-media-asset-id': String(asset.id),
                                } as Record<string, unknown>),
                            })
                            .run();
                    }}
                />
            ) : null}
        </div>
    );
}
