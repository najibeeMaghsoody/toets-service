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

    async fetchGroups() {
      await this.fetchUserId(); // Ensure userId is set

      if (!this.userId) {
        console.error("User ID is not set");
        return;
      }

      try {
        const response = await axios.get(
          `${import.meta.env.VITE_API_URL}/api/${this.userId}/groups`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("Fetched groups:", response.data);
        if (response.data && response.data.groups) {
          this.groups = response.data.groups;
        } else {
          console.error("Unexpected response structure:", response.data);
        }
      } catch (error) {
        console.error("Error fetching groups:", error);
        if (error.response) {
          console.error("Response data:", error.response.data);
          console.error("Status code:", error.response.status);
        }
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
          this.fetchGroups(); // Refresh the group list after adding a new group
        }
      } catch (error) {
        console.error("Error adding group:", error);
      }
    },

    async editGroup(groupId, groupData) {
      console.log(
        "Updaten van groep met ID:",
        groupId,
        "Nieuwe data:",
        groupData
      );

      try {
        const response = await axios.put(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}`,
          groupData,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("Update response:", response.data);

        if (response.data.success) {
          this.fetchGroups(); // Refresh de groep-lijst na updaten
        }
      } catch (error) {
        console.error("Error editing group:", error);
        if (error.response) {
          console.error("Response data:", error.response.data);
          console.error("Status code:", error.response.status);
        }
      }
    },

    async deleteGroup(groupId) {
      console.log("Verwijderen van groep met ID:", groupId);

      try {
        const response = await axios.delete(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}`,
          {
            headers: {
              Authorization: `Bearer ${this.token}`,
            },
          }
        );
        console.log("Delete response:", response.data);

        if (response.data.success) {
          this.fetchGroups(); // Refresh de lijst na verwijderen
        }
      } catch (error) {
        console.error("Error deleting group:", error);
        if (error.response) {
          console.error("Response data:", error.response.data);
          console.error("Status code:", error.response.status);
        }
      }
    },
    async addStudentToGroup(groupId, studentData) {
      try {
        const response = await axios.post(
          `${import.meta.env.VITE_API_URL}/api/groups/${groupId}/students`,
          studentData,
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
        console.error("Error adding student to group:", error);
      }
    },
  },
});
