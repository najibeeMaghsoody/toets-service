<template>
<div class="spinner-container">
    <mdui-circular-progress></mdui-circular-progress>
</div>
</template>

<script>
export default {
  name: 'Spinner',
  mounted() {
    this.$nextTick(() => {
      mdui.mutation();
    });
  },
};
</script>

<style scoped>
.spinner-container {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100vh;
  width: 100vw;
  position: fixed;
  top: 0;
  left: 0;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 9999;
}
</style>
