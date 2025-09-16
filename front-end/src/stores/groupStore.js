import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const groupStore = defineStore("groupStore", {
  state: () => ({
    groups: [],
    userId: null,
    loading: false,
    error: null,
  }),
  getters: {
    token: () => Cookies.get("token") || null,
  },
  actions: {
    async fetchUserId() {
      this.loading = true;
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/user`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        if (response.data?.id) {
          this.userId = response.data.id;
        } else {
          throw new Error("Invalid user data response");
        }
      } catch (error) {
        console.error("Error fetching user ID:", error);
        this.error = error.response?.data?.message || "Failed to fetch user ID";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async fetchGroups() {
      this.loading = true;
      try {
        await this.fetchUserId();
        if (!this.userId) throw new Error("No user ID available");

        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/${this.userId}/groups`,
          { headers: { Authorization: `Bearer ${this.token}` } }
        );

        this.groups = Array.isArray(response.data?.groups)
          ? response.data.groups
          : Object.values(response.data?.groups || {});
      } catch (error) {
        console.error("Error fetching groups:", error);
        this.error = error.response?.data?.message || "Failed to fetch groups";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async addGroup(groupData) {
      this.loading = true;
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/add-groups`,
          groupData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              "Content-Type": "application/json",
            },
          }
        );

        if (response.data?.success) {
          await this.fetchGroups();
          return response.data;
        }
        throw new Error(response.data?.message || "Invalid response");
      } catch (error) {
        console.error("Error adding group:", error);
        this.error = error.response?.data?.message || "Failed to add group";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async editGroup(groupId, data) {
      this.loading = true;
      try {
        const response = await axios.put(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}`,
          data,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              "Content-Type": "application/json",
            },
          }
        );

        if (response.data?.success) {
          const index = this.groups.findIndex((g) => g.group_id === groupId);
          if (index !== -1) {
            this.groups[index] = { ...this.groups[index], ...data };
          }
          return response.data;
        }
        throw new Error(response.data?.message || "Failed to update group");
      } catch (error) {
        console.error("API error updating group:", error);
        this.error = error.response?.data?.message || "Failed to update group";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async deleteGroup(groupId) {
      this.loading = true;
      try {
        // Optimistic update
        const originalGroups = [...this.groups];
        this.groups = this.groups.filter((group) => group.group_id !== groupId);

        const response = await axios.delete(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              Accept: "application/json",
            },
          }
        );

        if (!response.data?.success) {
          // Revert if failed
          this.groups = originalGroups;
          throw new Error(response.data?.message || "Delete failed");
        }
        return response.data;
      } catch (error) {
        console.error("Delete error:", error);
        this.error = error.response?.data?.message || "Failed to delete group";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    // async addStudentToGroup(groupId, studentData) {
    //   this.loading = true;
    //   console.log("Adding student to group:", groupId, studentData);
    //   try {
    //     const response = await axios.post(
    //       `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/add-student`,
    //       studentData,
    //       {
    //         headers: {
    //           Authorization: `Bearer ${this.token}`,
    //           "Content-Type": "application/json",
    //         },
    //       }
    //     );

    //     if (response.data?.user_id) {
    //       const groupIndex = this.groups.findIndex(
    //         (g) => g.group_id === groupId
    //       );
    //       if (groupIndex !== -1) {
    //         this.groups[groupIndex].users = this.groups[groupIndex].users || [];
    //         this.groups[groupIndex].users.push(response.data);
    //       }
    //       return response.data;
    //     }
    //     throw new Error(response.data?.message || "Invalid response format");
    //   } catch (error) {
    //     console.error("Error adding student:", error);
    //     this.error = error.response?.data?.message || "Failed to add student";
    //     throw error;
    //   } finally {
    //     this.loading = false;
    //   }
    // },

    // async deleteStudent(groupId, studentId) {
    //   this.loading = true;
    //   try {
    //     // Optimistic update
    //     const originalGroups = [...this.groups];
    //     const groupIndex = originalGroups.findIndex(
    //       (g) => g.group_id === groupId
    //     );
    //     if (groupIndex !== -1) {
    //       this.groups[groupIndex].users = this.groups[groupIndex].users.filter(
    //         (user) => user.user_id !== studentId
    //       );
    //     }

    //     const response = await axios.delete(
    //       `${
    //         import.meta.env.VITE_API_URL
    //       }/api/groups/${groupId}/students/${studentId}`,
    //       {
    //         headers: {
    //           Authorization: `Bearer ${this.token}`,
    //           Accept: "application/json",
    //         },
    //       }
    //     );

    //     if (!response.data?.success) {
    //       // Revert if failed
    //       this.groups = originalGroups;
    //       throw new Error(response.data?.message || "Delete failed");
    //     }
    //     return response.data;
    //   } catch (error) {
    //     console.error("Delete student error:", error);
    //     this.error =
    //       error.response?.data?.message || "Failed to delete student";
    //     throw error;
    //   } finally {
    //     this.loading = false;
    //   }
    // },
    async addStudentToGroup(groupId, studentData) {
      this.loading = true;
      console.log("Adding student to group:", groupId, studentData);
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/add-student`,
          studentData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              "Content-Type": "application/json",
            },
          }
        );

        if (response.data?.user_id) {
          const groupIndex = this.groups.findIndex(
            (g) => g.group_id === groupId
          );
          if (groupIndex !== -1) {
            this.groups[groupIndex].users = this.groups[groupIndex].users || [];
            this.groups[groupIndex].users.push(response.data);
          }
          return response.data;
        }
        throw new Error(response.data?.message || "Invalid response format");
      } catch (error) {
        console.error("Error adding student:", error);
        this.error = error.response?.data?.message || "Failed to add student";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async fetchAllStudents() {
      this.loading = true;
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/students`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error fetching all students:", error);
        this.error =
          error.response?.data?.message || "Failed to fetch students";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async updateStudent(studentId, studentData) {
      this.loading = true;
      try {
        const response = await axios.put(
          `${import.meta.env.VITE_API_URL}/api/students/${studentId}`,
          studentData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              "Content-Type": "application/json",
            },
          }
        );

        if (response.data?.user_id) {
          // Update student in all groups
          this.groups.forEach((group) => {
            if (group.users) {
              const studentIndex = group.users.findIndex(
                (u) => u.user_id === studentId
              );
              if (studentIndex !== -1) {
                group.users[studentIndex] = {
                  ...group.users[studentIndex],
                  ...studentData,
                };
              }
            }
          });
          return response.data;
        }
        throw new Error(response.data?.message || "Failed to update student");
      } catch (error) {
        console.error("Error updating student:", error);
        this.error =
          error.response?.data?.message || "Failed to update student";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async getAssignmentsByGroup(groupId) {
      this.loading = true;
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/examassignments/${groupId}`,
          { headers: { Authorization: `Bearer ${this.token}` } }
        );
        return response.data;
      } catch (error) {
        console.error("Error fetching assignments:", error);
        this.error =
          error.response?.data?.message || "Failed to fetch assignments";
        throw error;
      } finally {
        this.loading = false;
      }
    },

    async fetchStudentsInGroup(groupId) {
      this.loading = true;
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/students`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );

        // Update local state
        const groupIndex = this.groups.findIndex((g) => g.group_id === groupId);
        if (groupIndex !== -1) {
          this.groups[groupIndex].users = response.data;
        }

        return response.data;
      } catch (error) {
        console.error("Error fetching students in group:", error);
        this.error =
          error.response?.data?.message || "Failed to fetch group students";
        throw error;
      } finally {
        this.loading = false;
      }
    },
    async deleteStudent(groupId, studentId) {
      this.loading = true;
      console.log("Deleting student:", groupId, studentId); // Debug log

      try {
        // Optimistic update
        const originalGroups = [...this.groups];
        const groupIndex = this.groups.findIndex((g) => g.group_id === groupId);
        if (groupIndex !== -1) {
          this.groups[groupIndex].users = this.groups[groupIndex].users.filter(
            (user) => user.user_id !== studentId
          );
        }

        // API-aanroep
        const response = await axios.delete(
          `${
            import.meta.env.VITE_API_URL
          }/api/groups/${groupId}/students/${studentId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
              Accept: "application/json",
            },
          }
        );

        if (!response.data?.success) {
          // Revert state if API call fails
          this.groups = originalGroups;
          throw new Error(response.data?.message || "Delete failed");
        }

        console.log("Student deleted successfully:", response.data);
        return response.data;
      } catch (error) {
        console.error("Delete student error:", error);
        this.error =
          error.response?.data?.message || "Failed to delete student";
        throw error;
      } finally {
        this.loading = false;
      }
    },
  },
});
