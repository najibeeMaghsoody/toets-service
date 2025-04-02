import { defineStore } from "pinia";
import axios from "axios";
import Cookies from "js-cookie";

export const groupStore = defineStore("groupStore", {
  state: () => ({
    groups: [],
    userId: null,
  }),
  getters: {
    token: () => Cookies.get("token") || null,
  },
  actions: {
    async fetchUserId() {
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/user`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("User data:", response.data);

        if (response.data && response.data.id) {
          this.userId = response.data.id;
        } else {
          console.error("Invalid user data response:", response.data);
        }
      } catch (error) {
        console.error("Error fetching user ID:", error);
        if (error.response) {
          console.error("Response data:", error.response.data);
          console.error("Status code:", error.response.status);
        }
      }
    },

    // async fetchGroups() {
    //   await this.fetchUserId();

    //   if (!this.userId) {
    //     console.error("User ID is not set");
    //     return;
    //   }

    //   try {
    //     const response = await axios.get(
    //       `${import.meta.env.VITE_API_URL}/api/${this.userId}/groups`,
    //       {
    //         headers: {
    //           Authorization: `Bearer ${this.token}`,
    //         },
    //       }
    //     );

    //     console.log("Fetched groups:", response.data);
    //     if (response.data && response.data.groups) {
    //       this.groups = response.data.groups;
    //     } else {
    //       console.error("Unexpected response structure:", response.data);
    //     }
    //   } catch (error) {
    //     console.error("Error fetching groups:", error);
    //     if (error.response) {
    //       console.error("Response data:", error.response.data);
    //       console.error("Status code:", error.response.status);
    //     }
    //   }
    // },

    async fetchGroups() {
      await this.fetchUserId();
      if (!this.userId) return;

      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/${this.userId}/groups`,
          { headers: { Authorization: `Bearer ${this.token}` } }
        );

        // Convert object to array if needed
        this.groups = Array.isArray(response.data.groups)
          ? response.data.groups
          : Object.values(response.data.groups || {});
      } catch (error) {
        console.error("Error fetching groups:", error);
        this.groups = []; // Ensure it's always an array
      }
    },
    async addGroup(groupData) {
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/add-groups`,
          groupData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        if (response.data.success) {
          this.fetchGroups();
        }
      } catch (error) {
        console.error("Error adding group:", error);
      }
    },

    async editGroup(groupId, data) {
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

        if (response.data.success) {
          if (Array.isArray(this.groups)) {
            const index = this.groups.findIndex((g) => g.group_id === groupId);
            if (index !== -1) {
              this.groups[index].group_name = data.name;
            }
          } else {
            console.warn("Groups is not an array, cannot update locally");
            await this.fetchGroups();
          }
        }
        return response.data;
      } catch (error) {
        console.error("API error updating group:", error);
        throw error;
      }
    },

    async deleteStudent(groupId, studentId) {
      try {
        const response = await axios.delete(
          `${
            import.meta.env.VITE_API_URL
          }/api/groups/${groupId}/delete/${studentId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );

        if (response.data.success) {
          const groupIndex = this.groups.findIndex(
            (g) => g.group_id === groupId
          );
          if (groupIndex !== -1 && this.groups[groupIndex].users) {
            this.groups[groupIndex].users = this.groups[
              groupIndex
            ].users.filter((user) => user.user_id !== studentId);
          }
        }
        return response.data;
      } catch (error) {
        console.error("Error deleting student:", error);
        throw error;
      }
    },
    ///add student to the Group
    async fetchStudentsInGroup(groupId) {
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/students`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error fetching students in group:", error);
        return [];
      }
    },

    async addStudentToGroup(groupId, studentData) {
      if (!groupId) {
        console.error("Group ID is undefined or invalid");
        return;
      }

      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/student`, // Check if groupId is valid
          studentData,

          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("Student added:", response.data);

        if (response.data.success) {
          this.fetchGroups(groupId); // Reload students for the group
          closeAddStudentDialog();
        }
      } catch (error) {
        console.error("Error adding student:", error);
        if (error.response) {
          console.error("Response data:", error.response.data);
          console.error("Status code:", error.response.status);
        }
      }
    },

    async updateStudent(studentId, studentData) {
      try {
        const response = await axios.put(
          `${import.meta.env.VITE_API_URL}/api/students/${studentId}`,
          studentData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        return response.data;
      } catch (error) {
        console.error("Error updating student:", error);
        throw error;
      }
    },

    async deleteStudent(groupId, studentId) {
      console.log(
        "Sending DELETE request to:",
        `${
          import.meta.env.VITE_API_URL
        }/api/groups/${groupId}/delete/${studentId}`
      );
      try {
        const response = await axios.delete(
          `${
            import.meta.env.VITE_API_URL
          }/api/groups/${groupId}/delete/${studentId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("Response:", response.data);
        return response.data;
      } catch (error) {
        console.error("Error deleting student:", error.response?.data || error);
        throw error;
      }
    },
    ///fetch assignmet each group
    async getAssignmentsByGroup(groupId) {
      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/examassignments/${groupId}`,
          { headers: { Authorization: `Bearer ${this.token}` } }
        );
        return response.data;
      } catch (error) {
        console.error("Detailed error:", {
          url: error.config.url,
          status: error.response?.status,
          data: error.response?.data,
          headers: error.config.headers,
        });
        throw error;
      }
    },
  },
});
