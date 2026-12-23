import {
    PublicInput,
    PublicSelect,
} from '@/components/public/forms/form-primitives';
import type { ContactFormOption } from '@/types/contact';

export function ProjectTimelineSelection({
    options,
    timeline,
    expectedStartDate,
    onChange,
    errors,
}: {
    options: ContactFormOption[];
    timeline: string;
    expectedStartDate: string;
    onChange: (
        field: 'project_timeline' | 'expected_start_date',
        val: string,
    ) => void;
    errors: {
        project_timeline?: string;
        expected_start_date?: string;
    };
}) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <PublicSelect
                id="enquiry-project-timeline"
                name="project_timeline"
                label="Expected Timeline"
                placeholder="Select timeline preference (optional)"
                options={options}
                value={timeline}
                onChange={(e) => onChange('project_timeline', e.target.value)}
                theme="light"
                error={errors.project_timeline}
            />

            <PublicInput
                id="enquiry-expected-start-date"
                name="expected_start_date"
                type="date"
                label="Target Start Date (Optional)"
                value={expectedStartDate}
                onChange={(e) =>
                    onChange('expected_start_date', e.target.value)
                }
                theme="light"
                error={errors.expected_start_date}
            />
        </div>
    );
}
