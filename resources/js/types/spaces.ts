export type SpaceStatus = 'active' | 'archived';

export type SpaceNavigationItem = {
    id: number;
    title: string;
};

export type SpaceSummary = {
    id: number;
    title: string;
    subtitle: string | null;
    slug: string | null;
    public_url: string | null;
    status: SpaceStatus;
    can_visit: boolean;
};

export type SpacesPageProps = {
    spaces: SpaceSummary[];
    archivedCount: number;
};

export type SpaceFormValues = {
    title: string;
    subtitle: string;
    prompt: string;
    slug: string;
};
