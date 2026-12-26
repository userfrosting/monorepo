import { afterEach, beforeEach, describe, expect, test, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { defineComponent, h, ref } from 'vue'
import PageGroup from '../../../views/Admin/PageGroup.vue'
import PagePermission from '../../../views/Admin/PagePermission.vue'
import PageRole from '../../../views/Admin/PageRole.vue'
import PageUser from '../../../views/Admin/PageUser.vue'

const { permissionApiMock } = vi.hoisted(() => ({
    permissionApiMock: vi.fn()
}))

const route = {
    params: {
        slug: 'admins',
        id: '12',
        user_name: 'jane'
    }
}
const pageMeta = { title: '', hideTitle: false, hideBreadcrumbs: false }
const groupError = ref<any>(null)
const roleError = ref<any>(null)
const userError = ref<any>(null)
const permissionError = ref<any>(null)
const permission = ref({ id: 12, name: 'Permission Name' })
const fetchGroup = vi.fn().mockResolvedValue({ name: 'Admins', slug: 'admins' })
const fetchRole = vi.fn().mockResolvedValue({ name: 'Administrators', slug: 'admins' })
const fetchUser = vi.fn().mockResolvedValue({ full_name: 'Jane Doe', user_name: 'jane' })
const replaceRoute = vi.fn()

vi.mock('vue-router', () => ({
    useRoute: () => route,
    useRouter: () => ({ replace: replaceRoute })
}))

vi.mock('@userfrosting/sprinkle-core/stores', () => ({
    usePageMeta: () => pageMeta
}))

vi.mock('@userfrosting/sprinkle-admin/composables', () => ({
    useGroupApi: () => ({ fetchGroup, apiError: groupError }),
    usePermissionApi: (getId: () => unknown) => {
        permissionApiMock(getId)
        return { permission, error: permissionError }
    },
    useRoleApi: () => ({ fetchRole, apiError: roleError }),
    useUserApi: () => ({ fetchUser, apiError: userError })
}))

describe('Admin detail views', () => {
    beforeEach(() => {
        pageMeta.title = ''
        groupError.value = null
        permissionError.value = null
        roleError.value = null
        userError.value = null
    })

    afterEach(() => {
        vi.clearAllMocks()
    })

    test('PageGroup fetches group, updates page title, and renders child panels', async () => {
        const refreshActivities = vi.fn()
        const GroupActivitiesStub = defineComponent({
            setup(_, { expose }) {
                expose({ refresh: refreshActivities })

                return () => h('div', { 'data-test': 'group-activities' })
            }
        })
        const wrapper = mount(PageGroup, {
            global: {
                mocks: { $checkAccess: () => true, $route: route },
                stubs: {
                    GroupInfo: {
                        props: ['group'],
                        emits: ['groupUpdated'],
                        template: `
                            <button data-test="group-info" @click="$emit('groupUpdated')" />
                            <button data-test="group-slug-updated" @click="$emit('groupUpdated', 'new-admins')" />
                        `
                    },
                    GroupUsers: { template: '<div data-test="group-users" />' },
                    GroupActivities: GroupActivitiesStub,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })

        await vi.waitFor(() => {
            expect(fetchGroup).toHaveBeenCalledWith('admins')
            expect(pageMeta.title).toBe('Admins')
        })

        expect(wrapper.find('[data-test="group-info"]').exists()).toBe(true)
        expect(wrapper.find('[data-test="group-users"]').exists()).toBe(true)
        await wrapper.get('[data-test="group-info"]').trigger('click')
        expect(fetchGroup).toHaveBeenCalledTimes(2)
        expect(refreshActivities).toHaveBeenCalledOnce()
        await wrapper.get('[data-test="group-slug-updated"]').trigger('click')
        expect(replaceRoute).toHaveBeenCalledWith({
            name: 'admin.group',
            params: { slug: 'new-admins' }
        })

        groupError.value = { status: 404 }
        const errorWrapper = mount(PageGroup, {
            global: {
                mocks: { $checkAccess: () => true, $route: route },
                stubs: {
                    GroupInfo: true,
                    GroupUsers: true,
                    GroupActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        expect(errorWrapper.find('[data-test="error-page"]').exists()).toBe(true)
    })

    test('PagePermission updates title from permission and renders error branch', async () => {
        const okWrapper = mount(PagePermission, {
            global: {
                mocks: { $route: route },
                stubs: {
                    PermissionInfo: { template: '<div data-test="permission-info" />' },
                    PermissionUsers: { template: '<div data-test="permission-users" />' },
                    PermissionActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })

        await vi.waitFor(() => {
            expect(pageMeta.title).toBe('Permission Name')
        })
        expect(okWrapper.find('[data-test="permission-info"]').exists()).toBe(true)
        const permissionApiArgs = permissionApiMock.mock.calls[
            permissionApiMock.mock.calls.length - 1
        ] as [() => string]
        expect(permissionApiArgs[0]()).toBe('12')

        permission.value = { id: 13, name: 'Updated Permission' }
        await vi.waitFor(() => expect(pageMeta.title).toBe('Updated Permission'))

        permissionError.value = { status: 404 }
        const errorWrapper = mount(PagePermission, {
            global: {
                mocks: { $route: route },
                stubs: {
                    PermissionInfo: true,
                    PermissionUsers: true,
                    PermissionActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        expect(errorWrapper.find('[data-test="error-page"]').exists()).toBe(true)
    })

    test('PageRole fetches role and supports error branch', async () => {
        const refreshActivities = vi.fn()
        const RoleActivitiesStub = defineComponent({
            setup(_, { expose }) {
                expose({ refresh: refreshActivities })

                return () => h('div', { 'data-test': 'role-activities' })
            }
        })
        const wrapper = mount(PageRole, {
            global: {
                mocks: { $checkAccess: () => true },
                stubs: {
                    RoleInfo: {
                        props: ['role'],
                        emits: ['updated'],
                        template: `
                            <button data-test="role-info" @click="$emit('updated')" />
                            <button data-test="role-slug-updated" @click="$emit('updated', 'new-admins')" />
                        `
                    },
                    RoleUsers: { template: '<div data-test="role-users" />' },
                    RolePermissions: {
                        props: ['role'],
                        emits: ['updated'],
                        template:
                            '<button data-test="role-permissions" @click="$emit(\'updated\')" />'
                    },
                    RoleActivities: RoleActivitiesStub,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })

        await vi.waitFor(() => {
            expect(fetchRole).toHaveBeenCalledWith('admins')
            expect(pageMeta.title).toBe('Administrators')
        })
        expect(wrapper.find('[data-test="role-info"]').exists()).toBe(true)
        await wrapper.get('[data-test="role-info"]').trigger('click')
        expect(fetchRole).toHaveBeenCalledTimes(2)
        expect(refreshActivities).toHaveBeenCalledOnce()
        await wrapper.get('[data-test="role-slug-updated"]').trigger('click')
        expect(replaceRoute).toHaveBeenCalledWith({
            name: 'admin.role',
            params: { slug: 'new-admins' }
        })
        await wrapper.get('[data-test="role-permissions"]').trigger('click')
        expect(refreshActivities).toHaveBeenCalledTimes(2)

        roleError.value = { status: 500 }
        const errorWrapper = mount(PageRole, {
            global: {
                mocks: { $checkAccess: () => true },
                stubs: {
                    RoleInfo: true,
                    RoleUsers: true,
                    RolePermissions: true,
                    RoleActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        expect(errorWrapper.find('[data-test="error-page"]').exists()).toBe(true)
    })

    test('PageUser fetches user and supports error branch', async () => {
        const refreshActivities = vi.fn()
        const UserActivitiesStub = defineComponent({
            setup(_, { expose }) {
                expose({ refresh: refreshActivities })

                return () => h('div', { 'data-test': 'user-activities' })
            }
        })
        const wrapper = mount(PageUser, {
            global: {
                mocks: { $checkAccess: () => true },
                stubs: {
                    UserInfo: {
                        props: ['user'],
                        emits: ['updated'],
                        template: `
                            <button data-test="user-info" @click="$emit('updated')" />
                            <button data-test="user-name-updated" @click="$emit('updated', 'janedoe')" />
                        `
                    },
                    UserRoles: {
                        props: ['user'],
                        emits: ['updated'],
                        template: '<button data-test="user-roles" @click="$emit(\'updated\')" />'
                    },
                    UserPermissions: { template: '<div data-test="user-permissions" />' },
                    UserActivities: UserActivitiesStub,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })

        await vi.waitFor(() => {
            expect(fetchUser).toHaveBeenCalledWith('jane')
            expect(pageMeta.title).toBe('Jane Doe')
        })
        expect(wrapper.find('[data-test="user-info"]').exists()).toBe(true)
        await wrapper.get('[data-test="user-info"]').trigger('click')
        expect(fetchUser).toHaveBeenCalledTimes(2)
        expect(refreshActivities).toHaveBeenCalledTimes(1)
        await wrapper.get('[data-test="user-name-updated"]').trigger('click')
        expect(replaceRoute).toHaveBeenCalledWith({
            name: 'admin.user',
            params: { user_name: 'janedoe' }
        })
        await wrapper.get('[data-test="user-roles"]').trigger('click')
        expect(refreshActivities).toHaveBeenCalledTimes(2)

        userError.value = { status: 403 }
        const errorWrapper = mount(PageUser, {
            global: {
                mocks: { $checkAccess: () => true },
                stubs: {
                    UserInfo: true,
                    UserRoles: true,
                    UserPermissions: true,
                    UserActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        expect(errorWrapper.find('[data-test="error-page"]').exists()).toBe(true)
    })

    test('applies access gating for role, group and user side panels', async () => {
        const groupNoUsers = mount(PageGroup, {
            global: {
                mocks: {
                    $checkAccess: (permission: string) => permission !== 'view_group_field',
                    $route: route
                },
                stubs: {
                    GroupInfo: { props: ['group'], template: '<div data-test="group-info" />' },
                    GroupUsers: { template: '<div data-test="group-users" />' },
                    GroupActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        await vi.waitFor(() => expect(fetchGroup).toHaveBeenCalled())
        expect(groupNoUsers.find('[data-test="group-users"]').exists()).toBe(false)

        const rolePartial = mount(PageRole, {
            global: {
                mocks: {
                    $checkAccess: (permission: string) => permission === 'view_role_field'
                },
                stubs: {
                    RoleInfo: { props: ['role'], template: '<div data-test="role-info" />' },
                    RoleUsers: { template: '<div data-test="role-users" />' },
                    RolePermissions: {
                        props: ['role'],
                        template: '<div data-test="role-permissions" />'
                    },
                    RoleActivities: true,
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        await vi.waitFor(() => expect(fetchRole).toHaveBeenCalled())
        expect(rolePartial.find('[data-test="role-users"]').exists()).toBe(false)
        expect(rolePartial.find('[data-test="role-permissions"]').exists()).toBe(true)

        const roleNoPermissions = mount(PageRole, {
            global: {
                mocks: {
                    $checkAccess: (permission: string) => permission === 'view_role_users'
                },
                stubs: {
                    RoleInfo: true,
                    RoleUsers: true,
                    RolePermissions: { template: '<div data-test="role-permissions" />' },
                    RoleActivities: true,
                    UFErrorPage: true
                }
            }
        })
        await vi.waitFor(() => expect(fetchRole).toHaveBeenCalled())
        expect(roleNoPermissions.find('[data-test="role-permissions"]').exists()).toBe(false)

        const userPartial = mount(PageUser, {
            global: {
                mocks: {
                    $checkAccess: (permission: string) => permission === 'view_user_permissions'
                },
                stubs: {
                    UserInfo: { props: ['user'], template: '<div data-test="user-info" />' },
                    UserRoles: { props: ['user'], template: '<div data-test="user-roles" />' },
                    UserPermissions: { template: '<div data-test="user-permissions" />' },
                    UserActivities: { template: '<div data-test="user-activities" />' },
                    UFErrorPage: { template: '<div data-test="error-page" />' }
                }
            }
        })
        await vi.waitFor(() => expect(fetchUser).toHaveBeenCalled())
        expect(userPartial.find('[data-test="user-roles"]').exists()).toBe(false)
        expect(userPartial.find('[data-test="user-permissions"]').exists()).toBe(true)
        expect(userPartial.find('[data-test="user-activities"]').exists()).toBe(false)

        const userNoPermissions = mount(PageUser, {
            global: {
                mocks: {
                    $checkAccess: (permission: string) => permission === 'view_user_roles'
                },
                stubs: {
                    UserInfo: true,
                    UserRoles: true,
                    UserPermissions: { template: '<div data-test="user-permissions" />' },
                    UserActivities: true,
                    UFErrorPage: true
                }
            }
        })
        await vi.waitFor(() => expect(fetchUser).toHaveBeenCalled())
        expect(userNoPermissions.find('[data-test="user-permissions"]').exists()).toBe(false)
    })
})
