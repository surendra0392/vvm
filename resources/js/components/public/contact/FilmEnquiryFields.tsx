import { Lock } from 'lucide-react';
import { ProjectBudgetSelection } from '@/components/public/contact/ProjectBudgetSelection';
import {
    PublicInput,
    PublicMultiSelect,
    PublicSelect,
    PublicTextarea,
} from '@/components/public/forms/form-primitives';
import type {
    ContactFormSchemaData,
    FilmDetailsFormData,
} from '@/types/contact';

export function FilmEnquiryFields({
    filmDetails,
    budgetRangeKey,
    message,
    schema,
    onFilmChange,
    onBudgetChange,
    onMessageChange,
    errors,
}: {
    filmDetails: FilmDetailsFormData;
    budgetRangeKey: string;
    message: string;
    schema: ContactFormSchemaData;
    onFilmChange: <K extends keyof FilmDetailsFormData>(
        field: K,
        value: FilmDetailsFormData[K],
    ) => void;
    onBudgetChange: (next: string) => void;
    onMessageChange: (next: string) => void;
    errors: Record<string, string | undefined>;
}) {
    const requirementGroups: Array<{
        key: keyof ContactFormSchemaData['film_requirements'];
        title: string;
    }> = [
        { key: 'pre_release', title: 'Pre-Release Promotional Requirements' },
        {
            key: 'theatrical_release',
            title: 'Theatrical Release Requirements',
        },
        { key: 'post_release', title: 'Post-Release Requirements' },
        {
            key: 'cross_stage',
            title: 'Cross-Stage Creative, PR & Digital Capabilities',
        },
    ];

    return (
        <fieldset className="space-y-6">
            <legend className="font-display text-sm font-semibold tracking-[0.16em] text-gold uppercase">
                Film Promotion Details
            </legend>

            <div className="flex items-start gap-3 border border-gold/25 bg-[#18150f] px-4 py-3 text-xs text-[#d4cec2]">
                <Lock
                    className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                    aria-hidden="true"
                />
                <p>
                    All submitted film titles, schedules and promotional briefs
                    are handled as private business enquiries inside our
                    internal CRM. Nothing entered here is published to the
                    public website.
                </p>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <PublicInput
                    id="film-title"
                    name="film_details[film_title]"
                    type="text"
                    label="Film Title or Working Title"
                    placeholder="Working title (optional if confidential)"
                    value={filmDetails.film_title}
                    onChange={(e) => onFilmChange('film_title', e.target.value)}
                    theme="light"
                    error={errors['film_details.film_title']}
                />

                <PublicInput
                    id="film-production-house"
                    name="film_details[production_house]"
                    type="text"
                    label="Production House / Banner"
                    placeholder="Production banner name (optional)"
                    value={filmDetails.production_house}
                    onChange={(e) =>
                        onFilmChange('production_house', e.target.value)
                    }
                    theme="light"
                    error={errors['film_details.production_house']}
                />

                <PublicSelect
                    id="film-language"
                    name="film_details[language]"
                    label="Film Language"
                    placeholder="Select primary language (optional)"
                    options={schema.film_languages}
                    value={filmDetails.language}
                    onChange={(e) => onFilmChange('language', e.target.value)}
                    theme="light"
                    error={errors['film_details.language']}
                />

                <PublicSelect
                    id="film-genre"
                    name="film_details[genre]"
                    label="Genre"
                    placeholder="Select genre (optional)"
                    options={schema.film_genres}
                    value={filmDetails.genre}
                    onChange={(e) => onFilmChange('genre', e.target.value)}
                    theme="light"
                    error={errors['film_details.genre']}
                />

                <PublicSelect
                    id="film-status"
                    name="film_details[film_status]"
                    label="Current Film Production Status"
                    placeholder="Select production status (optional)"
                    options={schema.film_statuses}
                    value={filmDetails.film_status}
                    onChange={(e) =>
                        onFilmChange('film_status', e.target.value)
                    }
                    theme="light"
                    error={errors['film_details.film_status']}
                />

                <PublicSelect
                    id="film-release-type"
                    name="film_details[release_type]"
                    label="Release Type"
                    placeholder="Select planned release channel (optional)"
                    options={schema.film_release_types}
                    value={filmDetails.release_type}
                    onChange={(e) =>
                        onFilmChange('release_type', e.target.value)
                    }
                    theme="light"
                    error={errors['film_details.release_type']}
                />

                <PublicInput
                    id="film-release-date"
                    name="film_details[release_date]"
                    type="date"
                    label="Expected or Actual Release Date"
                    helpText="Optional. Post-release campaigns may enter a past theatrical release date."
                    value={filmDetails.release_date}
                    onChange={(e) =>
                        onFilmChange('release_date', e.target.value)
                    }
                    theme="light"
                    error={errors['film_details.release_date']}
                />

                <PublicInput
                    id="film-promotional-start-date"
                    name="film_details[promotional_start_date]"
                    type="date"
                    label="Target Promotional Start Date"
                    value={filmDetails.promotional_start_date}
                    onChange={(e) =>
                        onFilmChange('promotional_start_date', e.target.value)
                    }
                    theme="light"
                    error={errors['film_details.promotional_start_date']}
                />
            </div>

            <PublicInput
                id="film-target-audience"
                name="film_details[target_audience]"
                type="text"
                label="Target Audience or Market (Optional)"
                placeholder="e.g., Telugu theatrical & Pan-India youth digital audience"
                value={filmDetails.target_audience}
                onChange={(e) =>
                    onFilmChange('target_audience', e.target.value)
                }
                theme="light"
                error={errors['film_details.target_audience']}
            />

            <PublicMultiSelect
                legend="Promotional Stage(s) Needed"
                options={schema.film_stages}
                selected={filmDetails.selected_stages}
                onChange={(vals) => onFilmChange('selected_stages', vals)}
                helpText="Aligned with Visual Vibe Media's pre-release, theatrical release and post-release framework."
                theme="light"
                error={errors['film_details.selected_stages']}
            />

            <div className="space-y-4 border border-white/12 bg-[#0c0b09] p-4 sm:p-5">
                <p className="font-display text-xs font-semibold tracking-[0.16em] text-gold uppercase">
                    Selectable Promotional Deliverables &amp; Services
                </p>
                {requirementGroups.map((group) => (
                    <PublicMultiSelect
                        key={group.key}
                        legend={group.title}
                        options={schema.film_requirements[group.key] ?? []}
                        selected={filmDetails.selected_requirements}
                        onChange={(vals) =>
                            onFilmChange('selected_requirements', vals)
                        }
                        theme="light"
                    />
                ))}
            </div>

            <ProjectBudgetSelection
                options={schema.film_budget_ranges}
                value={budgetRangeKey}
                onChange={onBudgetChange}
                label="Indicative Campaign Budget Range (INR)"
                error={errors.budget_range_key}
            />

            <PublicTextarea
                id="enquiry-message"
                name="message"
                label="Campaign Brief & Additional Information"
                required
                rows={5}
                placeholder="Share your release window, teaser/trailer assets available, promotional priorities or any questions for our film promotions team."
                value={message}
                onChange={(e) => onMessageChange(e.target.value)}
                theme="light"
                error={errors.message}
            />
        </fieldset>
    );
}
