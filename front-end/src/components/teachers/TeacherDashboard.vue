<script>

export default {
  computed: {
  },
  mounted() {
  },
  methods: {
  }
}
</script>



<template>
    <mdui-container>
        <div class="mdui-row">
            <div class="mdui-col-xs-12 mdui-col-sm-6 mdui-col-md-4" v-for="teacher in teachers" :key="teacher.id">
                <mdui-card>
                    <mdui-card-primary>
                        <mdui-card-primary-title>{{ teacher.name }}</mdui-card-primary-title>
                        <mdui-card-primary-subtitle>{{ teacher.subject }}</mdui-card-primary-subtitle>
                    </mdui-card-primary>
                    <mdui-card-content>
                        {{ teacher.description }}
                    </mdui-card-content>
                    <mdui-card-actions>
                        <mdui-btn class="mdui-ripple mdui-color-theme-accent" @click="viewDetails(teacher.id)">View Details</mdui-btn>
                    </mdui-card-actions>
                </mdui-card>
            </div>
        </div>
        <div class="mdui-row">
            <div class="mdui-col-xs-12 mdui-col-sm-6 mdui-col-md-4" v-for="teacher in teachers" :key="teacher.id">
                <div class="mdui-card">
                    <div class="mdui-card-primary">
                        <div class="mdui-card-primary-title">{{ teacher.name }}</div>
                        <div class="mdui-card-primary-subtitle">{{ teacher.subject }}</div>
                    </div>
                    <div class="mdui-card-content">
                        {{ teacher.description }}
                    </div>
                    <div class="mdui-card-actions">
                        <button class="mdui-btn mdui-ripple mdui-color-theme-accent" @click="viewDetails(teacher.id)">View Details</button>
                    </div>
                </div>
            </div>
        </div>
    </mdui-container>
</template>