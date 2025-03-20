<script>
import axios from 'axios';

export default {
    data() {
        return {
            groups: [],
        };
    },
    mounted() {
        this.fetchGroups();
    },
    methods: {
        fetchGroups() {
            axios.get('/api/groups')
                .then(response => {
                    this.groups = response.data;
                })
                .catch(error => {
                    console.error('Error fetching groups:', error);
                });
        }
    }
};
</script>

<template>
    <div>
        <h1>Groups</h1>
        <ul>
            <li v-for="group in groups" :key="group.id">
                {{ group.name }}
            </li>
        </ul>
    </div>
</template>

<style scoped>
/* Add your styles here */
</style>
