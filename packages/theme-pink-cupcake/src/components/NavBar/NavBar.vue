<script setup lang="ts">
import AppLink from '../Content/AppLink.vue'

withDefaults(
    defineProps<{
        to?: string | { name: string }
        title?: string
    }>(),
    {
        to: '',
        title: ''
    }
)
</script>

<template>
    <header class="uf-navbar-sticky">
        <div class="uk-navbar-container uk-container uk-container-expand">
            <nav class="uk-navbar" uk-navbar>
                <div class="uk-navbar-left" data-test="navbar-left">
                    <ul class="uk-navbar-nav uk-hidden@m">
                        <li>
                            <a
                                href="#offcanvas-sidebar"
                                uk-toggle
                                class="uk-navbar-item"
                                :aria-label="$t('NAVIGATION_MENU')">
                                <font-awesome-icon icon="bars" />
                            </a>
                        </li>
                    </ul>
                    <AppLink :to="to" class="uk-navbar-item uk-logo" label="">
                        <slot name="title">{{ title }}</slot>
                    </AppLink>
                </div>
                <div class="uk-navbar-right uk-visible@m" data-test="navbar-right">
                    <ul class="uk-navbar-nav">
                        <slot></slot>
                    </ul>
                </div>
            </nav>
        </div>
    </header>
</template>
