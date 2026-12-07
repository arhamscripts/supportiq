import { PageProps as InertiaPageProps } from '@inertiajs/core';
import { AxiosInstance } from 'axios';
import { route as ziggyRoute } from 'ziggy-js';
import { PageProps as AppPageProps } from './';

declare global {
    interface Window {
        axios: AxiosInstance;
    }

    var route: typeof ziggyRoute;
}

declare module '@inertiajs/core' {
    interface PageProps extends InertiaPageProps, AppPageProps {}

    // Inertia 2.x: types the props shared by HandleInertiaRequests::share()
    // for usePage(), router events and the SSR page object.
    export interface InertiaConfig {
        sharedPageProps: AppPageProps;
    }
}
