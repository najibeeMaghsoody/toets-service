<script>
import axios from 'axios'; // Import axios
import { mapActions, mapState } from 'pinia';
import { useTeacherStore } from '@/stores/teacherStore.js';
import Spinner from '@/components/Spinner.vue';

export default {
    components: {
        Spinner,
    },
    data() {
        return {
            editingExamId: null,
            editingExamName: '',
            editingExamQuestions: [],
            showEditExamModal: false,
            showAddExamModal: false,
            showDeleteConfirmModal: false,
            examToDelete: null,
            newExamTitle: '',
            newExamDescription: '',
            permissionDenied: false,
            loading: true,
            loadingQuestions: false,
            showAssignToGroupModal: false,
            showAssignToStudentModal: false,
            selectedExamId: null,
            selectedGroupId: null,
            selectedStudentId: null,
            assignStartTime: '',
            assignEndTime: '',
            assignMaxMistakes: 0,
            assignErrors: {
                group: false,
                startTime: false,
                endTime: false,
                maxMistakes: false,
            },
            assignStudentId: null,
            assignStudentStartTime: '',
            assignStudentEndTime: '',
            assignStudentMaxMistakes: 0,
            assignStudentErrors: {
                student: false,
                startTime: false,
                endTime: false,
                maxMistakes: false,
            },
            assignErrorMessage: '', // For group assignment errors
            assignStudentErrorMessage: '', // For student assignment errors
            noStartEndTime: true, // Default to true
            noStudentStartEndTime: true, // Default to true for student modal
            timeLimit: false, // Default to false for group modal
            studentTimeLimit: false, // Default to false for student modal
        };
    },
    computed: {
        ...mapState(useTeacherStore, ['exams', 'permissionDenied', 'groups', 'students', 'token']), // Include token in computed properties
    },
    mounted() {
        this.loadExams();
        this.loadGroupsAndStudents();
    },
    watch: {
        permissionDenied(newValue) {
            if (newValue) {
                const snackbar = document.querySelector(".apiCallFailed");
                snackbar.open = true;
            }
        },
        exams(newValue) {
            console.log('Exams:', newValue);
        },
    },
    methods: {
        ...mapActions(useTeacherStore, [
            'fetchExams',
            'createExam',
            'fetchExamQuestions',
            'fetchQuestionAnswers',
            'updateExam',
            'updateQuestion',
            'updateAnswer',
            'createQuestion',
            'createAnswer',
            'deleteExam',
            'fetchGroups',
            'fetchStudents',
        ]),
        async loadExams() {
            try {
                await this.fetchExams();
            } catch (error) {
                console.error('Error fetching exams:', error);
                this.permissionDenied = true;
            } finally {
                this.loading = false;
            }
        },
        async loadGroupsAndStudents() {
            try {
                await this.fetchGroups();
                await this.fetchStudents();
            } catch (error) {
                console.error("Error loading groups or students:", error);
            }
        },
        async openEditExamModal(exam) {
            this.editingExamId = exam.id;
            this.editingExamName = exam.title;
            this.showEditExamModal = true;
            this.loadingQuestions = true;
            try {
                const questions = await this.fetchExamQuestions(exam.id);
                // Sort questions by order_index
                this.editingExamQuestions = questions.sort((a, b) => a.order_index - b.order_index);
                for (const question of this.editingExamQuestions) {
                    question.answers = await this.fetchQuestionAnswers(question.id);
                }
            } catch (error) {
                console.error('Error fetching exam questions and answers:', error);
            } finally {
                this.loadingQuestions = false;
            }
        },
        closeEditExamModal() {
            this.showEditExamModal = false;
            this.editingExamId = null;
            this.editingExamName = '';
            this.editingExamQuestions = [];
        },
        async saveExam() {
            try {
                await this.updateExam(this.editingExamId, { title: this.editingExamName });
                for (const [index, question] of this.editingExamQuestions.entries()) {
                    question.order_index = index; // Ensure order_index is updated before saving
                    if (question.id) {
                        await this.updateQuestion(question.id, { text: question.text, order_index: question.order_index });
                    } else {
                        const newQuestion = await this.createQuestion({ exam_id: this.editingExamId, text: question.text, order_index: question.order_index });
                        question.id = newQuestion.id;
                    }
                    for (const [answerIndex, answer] of question.answers.entries()) {
                        if (answer.id) {
                            await this.updateAnswer(answer.id, { text: answer.text, is_correct: answer.is_correct, order_index: answerIndex });
                        } else {
                            await this.createAnswer({ question_id: question.id, text: answer.text, is_correct: answer.is_correct, order_index: answerIndex });
                        }
                    }
                }
                this.closeEditExamModal();
            } catch (error) {
                console.error('Error saving exam:', error);
            }
        },
        confirmDeleteExam(examId) {
            this.examToDelete = examId;
            this.showDeleteConfirmModal = true;
        },
        async deleteExamById() {
            try {
                await this.deleteExam(this.examToDelete);
                await this.loadExams();
            } catch (error) {
                console.error('Error deleting exam:', error);
            } finally {
                this.showDeleteConfirmModal = false;
                this.examToDelete = null;
            }
        },
        addQuestion() {
            this.editingExamQuestions.push({
                id: null,
                text: '',
                answers: [{ id: null, text: '', is_correct: false }]
            });
        },
        addAnswer(questionIndex) {
            this.editingExamQuestions[questionIndex].answers.push({
                id: null,
                text: '',
                is_correct: false
            });
        },
        removeQuestion(questionIndex) {
            const question = this.editingExamQuestions[questionIndex];
            if (question.id) {
                // If the question exists in the database, delete it
                axios
                    .delete(`${import.meta.env.VITE_API_URL}/api/questions/${question.id}`, {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    })
                    .then(() => {
                        this.editingExamQuestions.splice(questionIndex, 1);
                        console.log(`Question ${question.id} deleted successfully.`);
                    })
                    .catch((error) => {
                        console.error(`Error deleting question ${question.id}:`, error);
                    });
            } else {
                // If the question is not yet saved, simply remove it from the array
                this.editingExamQuestions.splice(questionIndex, 1);
            }
        },
        removeAnswer(questionIndex, answerIndex) {
            const answer = this.editingExamQuestions[questionIndex].answers[answerIndex];
            if (answer.id) {
                // If the answer exists in the database, delete it
                axios
                    .delete(`${import.meta.env.VITE_API_URL}/api/answeroption/${answer.id}`, {
                        headers: {
                            Authorization: `Bearer ${this.token}`,
                        },
                    })
                    .then(() => {
                        this.editingExamQuestions[questionIndex].answers.splice(answerIndex, 1);
                        console.log(`Answer ${answer.id} deleted successfully.`);
                    })
                    .catch((error) => {
                        console.error(`Error deleting answer ${answer.id}:`, error);
                    });
            } else {
                // If the answer is not yet saved, simply remove it from the array
                this.editingExamQuestions[questionIndex].answers.splice(answerIndex, 1);
            }
        },
        async moveQuestionUp(index) {
            if (index > 0) {
                // Swap questions in the local array
                const temp = this.editingExamQuestions[index - 1];
                this.editingExamQuestions[index - 1] = this.editingExamQuestions[index];
                this.editingExamQuestions[index] = temp;

                // Update order_index in the local array
                this.editingExamQuestions[index - 1].order_index = index - 1;
                this.editingExamQuestions[index].order_index = index;

                // Update order_index in the database
                try {
                    await this.updateQuestion(this.editingExamQuestions[index - 1].id, {
                        order_index: this.editingExamQuestions[index - 1].order_index,
                    });
                    await this.updateQuestion(this.editingExamQuestions[index].id, {
                        order_index: this.editingExamQuestions[index].order_index,
                    });
                } catch (error) {
                    console.error("Error updating question order:", error);
                }
            }
        },
        async moveQuestionDown(index) {
            if (index < this.editingExamQuestions.length - 1) {
                // Swap questions in the local array
                const temp = this.editingExamQuestions[index + 1];
                this.editingExamQuestions[index + 1] = this.editingExamQuestions[index];
                this.editingExamQuestions[index] = temp;

                // Update order_index in the local array
                this.editingExamQuestions[index + 1].order_index = index + 1;
                this.editingExamQuestions[index].order_index = index;

                // Update order_index in the database
                try {
                    await this.updateQuestion(this.editingExamQuestions[index + 1].id, {
                        order_index: this.editingExamQuestions[index + 1].order_index,
                    });
                    await this.updateQuestion(this.editingExamQuestions[index].id, {
                        order_index: this.editingExamQuestions[index].order_index,
                    });
                } catch (error) {
                    console.error("Error updating question order:", error);
                }
            }
        },
        openAddExamModal() {
            this.showAddExamModal = true;
            this.newExamTitle = '';
            this.newExamDescription = '';
        },
        closeAddExamModal() {
            this.showAddExamModal = false;
            this.newExamTitle = '';
            this.newExamDescription = '';
        },
        async saveNewExam() {
            try {
                await this.createExam({ title: this.newExamTitle, description: this.newExamDescription });
                await this.loadExams();
                this.closeAddExamModal();
            } catch (error) {
                console.error('Error creating new exam:', error);
            }
        },
        openAssignToGroupModal(examId) {
            this.selectedExamId = examId;
            this.assignStartTime = '';
            this.assignEndTime = '';
            this.assignMaxMistakes = 0;
            this.showAssignToGroupModal = true;
        },
        openAssignToStudentModal(examId) {
            this.selectedExamId = examId;
            this.assignStudentId = null;
            this.assignStudentStartTime = '';
            this.assignStudentEndTime = '';
            this.assignStudentMaxMistakes = 0;
            this.showAssignToStudentModal = true;
        },
        closeAssignToGroupModal() {
            this.showAssignToGroupModal = false;
            this.selectedExamId = null;
            this.selectedGroupId = null;
        },
        closeAssignToStudentModal() {
            this.showAssignToStudentModal = false;
            this.selectedExamId = null;
            this.selectedStudentId = null;
        },
        async assignToGroup() {
            // Reset validation errors
            this.assignErrors.group = !this.selectedGroupId;
            this.assignErrors.startTime = !this.noStartEndTime && !this.assignStartTime;
            this.assignErrors.endTime = !this.noStartEndTime && !this.assignEndTime;
            this.assignErrors.maxMistakes = this.assignMaxMistakes === null || this.assignMaxMistakes === '';

            // If any field is invalid, stop submission
            if (this.assignErrors.group || this.assignErrors.startTime || this.assignErrors.endTime || this.assignErrors.maxMistakes) {
                this.assignErrorMessage = "All fields are required.";
                return;
            }

            try {
                const startTime = this.noStartEndTime ? null : this.assignStartTime.replace('T', ' ');
                const endTime = this.noStartEndTime ? null : this.assignEndTime.replace('T', ' ');

                await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/examassignment`,
                    {
                        exam_id: this.selectedExamId,
                        group_id: this.selectedGroupId,
                        start_time: startTime,
                        end_time: endTime,
                        max_allowed_mistakes: this.assignMaxMistakes,
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`, // Use the token from the teacherStore
                        },
                    }
                );

                console.log(`Assigned exam ${this.selectedExamId} to group ${this.selectedGroupId}`);
                this.closeAssignToGroupModal();
            } catch (error) {
                this.assignErrorMessage = error.response?.data?.message || error.response?.data?.error || "An error occurred while assigning to group.";
                console.error("Error assigning to group:", error);
            }
        },
        async assignToStudent() {
            // Reset validation errors
            this.assignStudentErrors.student = !this.assignStudentId;
            this.assignStudentErrors.startTime = !this.noStudentStartEndTime && !this.assignStudentStartTime;
            this.assignStudentErrors.endTime = !this.noStudentStartEndTime && !this.assignStudentEndTime;
            this.assignStudentErrors.maxMistakes = this.assignStudentMaxMistakes === null || this.assignStudentMaxMistakes === '';

            // If any field is invalid, stop submission
            if (this.assignStudentErrors.student || this.assignStudentErrors.startTime || this.assignStudentErrors.endTime || this.assignStudentErrors.maxMistakes) {
                this.assignStudentErrorMessage = "All fields are required.";
                return;
            }

            try {
                const startTime = this.noStudentStartEndTime ? null : this.assignStudentStartTime.replace('T', ' ');
                const endTime = this.noStudentStartEndTime ? null : this.assignStudentEndTime.replace('T', ' ');

                await axios.post(
                    `${import.meta.env.VITE_API_URL}/api/examassignment`,
                    {
                        exam_id: this.selectedExamId,
                        student_id: this.assignStudentId,
                        start_time: startTime,
                        end_time: endTime,
                        max_allowed_mistakes: this.assignStudentMaxMistakes,
                    },
                    {
                        headers: {
                            Authorization: `Bearer ${this.token}`, // Use the token from the teacherStore
                        },
                    }
                );

                console.log(`Assigned exam ${this.selectedExamId} to student ${this.assignStudentId}`);
                this.closeAssignToStudentModal();
            } catch (error) {
                this.assignStudentErrorMessage = error.response?.data?.message || error.response?.data?.error || "An error occurred while assigning to student.";
                console.error("Error assigning to student:", error);
            }
        },
        toggleStartEndTime() {
            if (this.noStartEndTime) {
                this.assignStartTime = '';
                this.assignEndTime = '';
            }
        },
        toggleStudentStartEndTime() {
            if (this.noStudentStartEndTime) {
                this.assignStudentStartTime = '';
                this.assignStudentEndTime = '';
            }
        },
        toggleTimeLimit() {
            this.timeLimit = !this.timeLimit; // Toggle the state
            if (!this.timeLimit) {
                this.assignStartTime = '';
                this.assignEndTime = '';
            }
        },
        toggleStudentTimeLimit() {
            this.studentTimeLimit = !this.studentTimeLimit; // Toggle the state
            if (!this.studentTimeLimit) {
                this.assignStudentStartTime = '';
                this.assignStudentEndTime = '';
            }
        },
    }
};
</script>

<template>
    <NavigationRail />
    <div class="flex-1 p-6">
        <h2 class="mb-4">Exams:</h2>
        <Spinner v-if="loading" />
        <div class="mdui-grid gap-4 grid grid-cols-auto-fill"
            style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <mdui-card v-for="exam in exams" :key="exam.id" class="p-4 rounded-lg card-background select-none flex flex-col border border-gray-300 relative">
                <div class="relative w-full flex justify-between items-center">
                    <h3>{{ exam.title }}</h3>
                    <div>
                        <mdui-button-icon icon="edit" @click="openEditExamModal(exam)" />
                        <mdui-button-icon icon="delete" @click="confirmDeleteExam(exam.id)" />
                    </div>
                </div>
                <p>{{ exam.description }}</p>
                <div class="absolute bottom-2 right-2">
                    <mdui-dropdown>
                        <mdui-button slot="trigger" class="mdui-btn-icon m-0 p-0">Assign</mdui-button>
                        <mdui-menu>
                            <mdui-menu-item @click="openAssignToGroupModal(exam.id)">To group</mdui-menu-item>
                            <mdui-menu-item @click="openAssignToStudentModal(exam.id)">To student</mdui-menu-item>
                        </mdui-menu>
                    </mdui-dropdown>
                </div>
            </mdui-card>
            <!-- Add Exam Card -->
            <mdui-card @click="openAddExamModal" class="p-4 rounded-lg card-background select-none flex flex-col justify-center items-center border border-gray-300 cursor-pointer">
                <span class="material-symbols-outlined text-4xl">add</span>
                <p class="mt-2">Add Exam</p>
            </mdui-card>
        </div>

        <!-- Edit Exam Modal -->
        <mdui-dialog :open="showEditExamModal" @close="closeEditExamModal" class="m-4">
            <div class="mdui-dialog-title">Edit Exam</div>
            <div class="mdui-dialog-content">
            <mdui-text-field label="Title" v-model="editingExamName" class="mb-4" />
            <h4 class="mb-2">Questions</h4>
            <Spinner v-if="loadingQuestions" />
            <ul v-else>
                <li v-for="(question, qIndex) in editingExamQuestions" :key="question.id" class="mb-4">
                <div class="flex items-center mb-2">
                    <mdui-button-icon icon="arrow_upward" @click="moveQuestionUp(qIndex)" />
                    <mdui-button-icon icon="arrow_downward" @click="moveQuestionDown(qIndex)" />
                    <h5 class="ml-2">Question {{ qIndex + 1 }}</h5>
                </div>
                <mdui-text-field label="Question" v-model="question.text" class="mb-2" />
                <ul>
                    <li v-for="(answer, aIndex) in question.answers" :key="answer.id" class="flex items-center mb-2">
                    <mdui-text-field label="Answer" v-model="answer.text" class="flex-1 mr-2" />
                    <mdui-checkbox 
                        :checked="answer.is_correct === 1" 
                        @change="answer.is_correct = $event.target.checked ? 1 : 0">
                        Correct
                    </mdui-checkbox>
                    <mdui-button-icon icon="delete" @click="removeAnswer(qIndex, aIndex)" />
                    </li>
                </ul>
                <mdui-button @click="addAnswer(qIndex)">Add Answer</mdui-button>
                <mdui-button @click="removeQuestion(qIndex)" class="mdui-color-red">Remove Question</mdui-button>
                </li>
            </ul>
            <mdui-button @click="addQuestion">Add Question</mdui-button>
            </div>
            <hr class="border-gray-300 my-4" />
            <mdui-dialog-actions class="mt-4">
            <mdui-button @click="closeEditExamModal" class="mr-2">Cancel</mdui-button>
            <mdui-button @click="saveExam">Save</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>

        <!-- Add Exam Modal -->
        <mdui-dialog :open="showAddExamModal" @close="closeAddExamModal" class="m-4">
            <div class="mdui-dialog-title">Add New Exam</div>
            <div class="mdui-dialog-content">
                <mdui-text-field label="Exam Title" v-model="newExamTitle" class="mb-4" />
                <mdui-text-field label="Description" v-model="newExamDescription" class="mb-4" />
            </div>
            <hr class="border-gray-300 my-4" />
            <mdui-dialog-actions class="mt-4">
                <mdui-button @click="closeAddExamModal" class="mr-2">Cancel</mdui-button>
                <mdui-button @click="saveNewExam">Save</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>

        <!-- Delete Confirmation Modal -->
        <mdui-dialog :open="showDeleteConfirmModal" @close="() => (showDeleteConfirmModal = false)" class="m-4">
            <div class="mdui-dialog-title">Confirm Delete</div>
            <div class="mdui-dialog-content">
                Are you sure you want to delete this exam?
            </div>
            <hr class="border-gray-300 my-4" />
            <mdui-dialog-actions class="mt-4">
                <mdui-button @click="() => (showDeleteConfirmModal = false)" class="mr-2">Cancel</mdui-button>
                <mdui-button @click="deleteExamById" class="mdui-color-red">Delete</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>

        <!-- Assign to Group Modal -->
        <mdui-dialog :open="showAssignToGroupModal" @close="closeAssignToGroupModal" class="m-4">
            <div class="mdui-dialog-title">Assign to Group</div>
            <div class="mdui-dialog-content">
                <div class="mb-4">
                    <label for="group-select" class="block mb-2">Select a group</label>
                    <select id="group-select" v-model="selectedGroupId" class="mdui-select">
                        <option disabled value="">Select a group</option>
                        <option v-for="group in groups" :key="group.id" :value="group.id">
                            {{ group.name }}
                        </option>
                    </select>
                    <span v-if="assignErrors.group" class="text-red-500 text-sm">Group is required.</span>
                </div>

                <div class="mt-4">
                    <mdui-checkbox v-model="timeLimit" @change="toggleTimeLimit">
                        Time Limit
                    </mdui-checkbox>
                </div>

                <mdui-text-field
                    label="Start Time"
                    type="datetime-local"
                    v-model="assignStartTime"
                    class="mt-4"
                    :disabled="!timeLimit"
                />
                <span v-if="assignErrors.startTime" class="text-red-500 text-sm">Start time is required.</span>

                <mdui-text-field
                    label="End Time"
                    type="datetime-local"
                    v-model="assignEndTime"
                    class="mt-4"
                    :disabled="!timeLimit"
                />
                <span v-if="assignErrors.endTime" class="text-red-500 text-sm">End time is required.</span>

                <mdui-text-field
                    label="Max Allowed Mistakes"
                    type="number"
                    v-model="assignMaxMistakes"
                    class="mt-4"
                />
                <span v-if="assignErrors.maxMistakes" class="text-red-500 text-sm">Max allowed mistakes is required.</span>
            </div>
            <mdui-snackbar v-if="assignErrorMessage" class="bg-red-300" closeable>{{ assignErrorMessage }}</mdui-snackbar>
            <hr class="border-gray-300 my-4" />
            <mdui-dialog-actions class="mt-4">
                <mdui-button @click="closeAssignToGroupModal" class="mr-2">Cancel</mdui-button>
                <mdui-button @click="assignToGroup">Assign</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>

        <!-- Assign to Student Modal -->
        <mdui-dialog :open="showAssignToStudentModal" @close="closeAssignToStudentModal" class="m-4">
            <div class="mdui-dialog-title">Assign to Student</div>
            <div class="mdui-dialog-content">
            <div class="mb-4">
                <label for="student-select" class="block mb-2">Select a student</label>
                <select id="student-select" v-model="assignStudentId" class="mdui-select">
                <option disabled value="">Select a student</option>
                <option v-for="student in students" :key="student.id" :value="student.id">
                    {{ student.name }}
                </option>
                </select>
                <span v-if="assignStudentErrors.student" class="text-red-500 text-sm">Student is required.</span>
            </div>

            <div class="mt-4">
                <mdui-checkbox v-model="studentTimeLimit" @change="toggleStudentTimeLimit">
                Time Limit
                </mdui-checkbox>
            </div>

            <mdui-text-field
                label="Start Time"
                type="datetime-local"
                v-model="assignStudentStartTime"
                class="mt-4"
                :disabled="!studentTimeLimit"
            />
            <span v-if="assignStudentErrors.startTime" class="text-red-500 text-sm">Start time is required.</span>

            <mdui-text-field
                label="End Time"
                type="datetime-local"
                v-model="assignStudentEndTime"
                class="mt-4"
                :disabled="!studentTimeLimit"
            />
            <span v-if="assignStudentErrors.endTime" class="text-red-500 text-sm">End time is required.</span>

            <mdui-text-field
                label="Max Allowed Mistakes"
                type="number"
                v-model="assignStudentMaxMistakes"
                class="mt-4"
            />
            <span v-if="assignStudentErrors.maxMistakes" class="text-red-500 text-sm">Max allowed mistakes is required.</span>
            </div>
            <mdui-snackbar v-if="assignStudentErrorMessage" class="bg-red-300" closeable>{{ assignStudentErrorMessage }}</mdui-snackbar>
            <hr class="border-gray-300 my-4" />
            <mdui-dialog-actions class="mt-4">
            <mdui-button @click="closeAssignToStudentModal" class="mr-2">Cancel</mdui-button>
            <mdui-button @click="assignToStudent">Assign</mdui-button>
            </mdui-dialog-actions>
        </mdui-dialog>
    </div>
    <mdui-snackbar class="apiCallFailed bg-red-300" closeable>❌ Failed to load Exams</mdui-snackbar>
</template>

<style scoped>
.mdui-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
    padding: 16px;
}

.mdui-card {
    transition: transform 0.2s;
    position: relative;
}

.mdui-card:hover {
    transform: scale(1.05);
}

.mdui-card .absolute {
    position: absolute;
}
</style>
