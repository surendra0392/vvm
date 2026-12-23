import { IndustrySelection } from '@/components/public/contact/IndustrySelection';
import { ProjectBudgetSelection } from '@/components/public/contact/ProjectBudgetSelection';
import { ProjectTimelineSelection } from '@/components/public/contact/ProjectTimelineSelection';
import { ServiceSelection } from '@/components/public/contact/ServiceSelection';
import {
    PublicInput,
    PublicMultiSelect,
    PublicTextarea,
} from '@/components/public/forms/form-primitives';
import type {
    ContactFormSchemaData,
    ContactIndustryOption,
    ContactServiceOption,
} from '@/types/contact';

export function ProjectEnquiryFields({
    projectName,
    serviceIds,
    industryId,
    industryFallback,
    projectObjectives,
    budgetRangeKey,
    projectTimeline,
    expectedStartDate,
    message,
    services,
    industries,
    schema,
    onFieldChange,
    onServicesChange,
    onIndustryChange,
    onObjectivesChange,
    onSwitchToFilmEnquiry,
    errors,
}: {
    projectName: string;
    serviceIds: number[];
    industryId: string;
    industryFallback: string;
    projectObjectives: string[];
    budgetRangeKey: string;
    projectTimeline: string;
    expectedStartDate: string;
    message: string;
    services: ContactServiceOption[];
    industries: ContactIndustryOption[];
    schema: ContactFormSchemaData;
    onFieldChange: (
        field:
            | 'project_name'
            | 'budget_range_key'
            | 'project_timeline'
            | 'expected_start_date'
            | 'message',
        val: string,
    ) => void;
    onServicesChange: (nextIds: number[]) => void;
    onIndustryChange: (nextIndustryId: string, nextFallback: string) => void;
    onObjectivesChange: (next: string[]) => void;
    onSwitchToFilmEnquiry: () => void;
    errors: Record<string, string | undefined>;
}) {
    return (
        <fieldset className="space-y-5">
            <legend className="font-display text-sm font-semibold tracking-[0.16em] text-gold uppercase">
                Project &amp; Service Requirements
            </legend>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <PublicInput
                    id="enquiry-project-name"
                    name="project_name"
                    type="text"
                    label="Project or Brand Title (Optional)"
                    placeholder="e.g., Festive Brand Launch Campaign"
                    value={projectName}
                    onChange={(e) =>
                        onFieldChange('project_name', e.target.value)
                    }
                    theme="light"
                    error={errors.project_name}
                />

                <IndustrySelection
                    industries={industries}
                    fallbacks={schema.industry_fallbacks}
                    industryId={industryId}
                    industryFallback={industryFallback}
                    onChange={onIndustryChange}
                    error={errors.industry_id}
                />
            </div>

            <ServiceSelection
                services={services}
                selectedIds={serviceIds}
                onChange={onServicesChange}
                onSwitchToFilmEnquiry={onSwitchToFilmEnquiry}
                error={errors.service_ids || errors.service_id}
            />

            <PublicMultiSelect
                legend="Project Objectives (Optional)"
                options={schema.project_objectives}
                selected={projectObjectives}
                onChange={onObjectivesChange}
                helpText="Select any objectives that apply to your campaign or brand goals."
                theme="light"
                error={errors.project_objectives}
            />

            <ProjectBudgetSelection
                options={schema.project_budget_ranges}
                value={budgetRangeKey}
                onChange={(val) => onFieldChange('budget_range_key', val)}
                error={errors.budget_range_key}
            />

            <ProjectTimelineSelection
                options={schema.project_timelines}
                timeline={projectTimeline}
                expectedStartDate={expectedStartDate}
                onChange={onFieldChange}
                errors={{
                    project_timeline: errors.project_timeline,
                    expected_start_date: errors.expected_start_date,
                }}
            />

            <PublicTextarea
                id="enquiry-message"
                name="message"
                label="Project Description & Requirements"
                required
                rows={5}
                placeholder="Tell us about your brand, deliverables, campaign goals and any context you would like our team to know."
                value={message}
                onChange={(e) => onFieldChange('message', e.target.value)}
                theme="light"
                error={errors.message}
            />
        </fieldset>
    );
}
