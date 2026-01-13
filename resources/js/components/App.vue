<template>
  <div class="container">
    <h1>Task Management</h1>
    
    <!-- Create Task Form -->
    <div class="card mb-4">
      <div class="card-header">Create New Task</div>
      <div class="card-body">
        <form @submit.prevent="createTask">
          <div class="mb-3">
            <label for="title" class="form-label">Title *</label>
            <input 
              type="text" 
              class="form-control" 
              id="title" 
              v-model="newTask.title" 
              required
              maxlength="255"
            >
          </div>
          <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea 
              class="form-control" 
              id="description" 
              v-model="newTask.description"
              rows="3"
            ></textarea>
          </div>
          <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-control" id="status" v-model="newTask.status">
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="completed">Completed</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="due_date" class="form-label">Due Date</label>
            <input 
              type="date" 
              class="form-control" 
              id="due_date" 
              v-model="newTask.due_date"
            >
          </div>
          <button type="submit" class="btn btn-primary" :disabled="isCreating">
            <span v-if="isCreating" class="spinner-border spinner-border-sm"></span>
            {{ isCreating ? 'Creating...' : 'Create Task' }}
          </button>
        </form>
      </div>
    </div>

    <!-- Task List -->
    <div class="card">
      <div class="card-header">
        Task List
        <div class="float-end">
          <select v-model="filterStatus" @change="fetchTasks()" class="form-select form-select-sm d-inline w-auto">
            <option value="">All Status</option>
            <option value="pending">Pending</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
          </select>
        </div>
      </div>
      <div class="card-body">
        <div v-if="loading" class="text-center">
          <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
        </div>
        
        <div v-else-if="tasks.length === 0" class="text-center">
          <p class="text-muted">No tasks found. Create your first task above!</p>
        </div>
        
        <div v-else>
          <table class="table table-striped table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Description</th>
                <th>Status</th>
                <th>Due Date</th>
                <th>Created At</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="task in tasks" :key="task.id">
                <td>{{ task.id }}</td>
                <td>{{ task.title }}</td>
                <td>{{ task.description || '-' }}</td>
                <td>
                  <select 
                    class="form-select form-select-sm" 
                    v-model="task.status"
                    @change="updateTaskStatus(task)"
                    :disabled="isUpdating === task.id"
                  >
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                  </select>
                  <small v-if="isUpdating === task.id" class="text-muted">Updating...</small>
                </td>
                <td>{{ task.due_date || '-' }}</td>
                <td>{{ formatDate(task.created_at) }}</td>
                <td>
                  <button 
                    class="btn btn-danger btn-sm"
                    @click="deleteTask(task.id)"
                    :disabled="isDeleting === task.id"
                  >
                    <span v-if="isDeleting === task.id" class="spinner-border spinner-border-sm"></span>
                    {{ isDeleting === task.id ? 'Deleting...' : 'Delete' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
          
          <!-- Pagination -->
            <nav v-if="pagination.last_page > 1" aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <li class="page-item" :class="{ disabled: pagination.current_page === 1 }">
                    <button 
                        class="page-link" 
                        @click="fetchTasks(pagination.current_page - 1)"
                        :disabled="pagination.current_page === 1"
                    >
                        &laquo; Previous
                    </button>
                    </li>
                    
                    <!-- Page numbers -->
                    <li 
                    v-for="page in pagination.last_page" 
                    :key="page"
                    class="page-item"
                    :class="{ active: page === pagination.current_page }"
                    >
                    <button 
                        class="page-link" 
                        @click="fetchTasks(page)"
                    >
                        {{ page }}
                    </button>
                    </li>
                    
                    <li class="page-item" :class="{ disabled: pagination.current_page === pagination.last_page }">
                    <button 
                        class="page-link" 
                        @click="fetchTasks(pagination.current_page + 1)"
                        :disabled="pagination.current_page === pagination.last_page"
                    >
                        Next &raquo;
                    </button>
                    </li>
                </ul>
            
                <div class="text-center text-muted mt-2">
                    Showing {{ tasks.length }} of {{ pagination.total }} tasks
                    (Page {{ pagination.current_page }} of {{ pagination.last_page }})
                </div>
            </nav>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

const tasks = ref([])
const loading = ref(false)
const filterStatus = ref('')
const isCreating = ref(false)
const isUpdating = ref(null)
const isDeleting = ref(null)

// Pagination data
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
  links: {
    first: null,
    last: null,
    prev: null,
    next: null
  }
})

const newTask = ref({
  title: '',
  description: '',
  status: 'pending',
  due_date: ''
})

// Format date for display
const formatDate = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Fetch tasks with pagination
const fetchTasks = async (page = 1) => {
  loading.value = true
  try {
    let url = `/api/tasks?page=${page}`
    if (filterStatus.value) {
      url += `&status=${filterStatus.value}`
    }
    
    const response = await axios.get(url)
    
    // Set tasks data
    tasks.value = response.data.data
    
    // Handle pagination data - check for different response structures
    if (response.data.meta) {
      // Standard Laravel pagination with meta
      pagination.value = {
        current_page: response.data.meta.current_page || 1,
        last_page: response.data.meta.last_page || 1,
        total: response.data.meta.total || 0,
        per_page: response.data.meta.per_page || 10
      }
    } else if (response.data.current_page) {
      // Direct pagination properties
      pagination.value = {
        current_page: response.data.current_page,
        last_page: response.data.last_page || 1,
        total: response.data.total || response.data.data?.length || 0,
        per_page: response.data.per_page || 10
      }
    } else {
      // No pagination data - probably no results or error
      pagination.value = {
        current_page: 1,
        last_page: 1,
        total: response.data.data?.length || 0,
        per_page: 10
      }
    }
    
    console.log('Pagination after fetch:', pagination.value) // Debug
    
  } catch (error) {
    console.error('Error fetching tasks:', error)
    alert('Failed to fetch tasks. Please try again.')
  } finally {
    loading.value = false
  }
}

// Create new task
const createTask = async () => {
  if (!newTask.value.title.trim()) {
    alert('Title is required')
    return
  }
  
  isCreating.value = true
  try {
    await axios.post('/api/tasks', newTask.value)
    
    // Reset form
    newTask.value = { 
      title: '', 
      description: '', 
      status: 'pending', 
      due_date: '' 
    }
    
    // Refresh task list (go to first page for new task)
    fetchTasks(1)
    
    alert('Task created successfully!')
  } catch (error) {
    console.error('Error creating task:', error)
    
    if (error.response?.data?.errors) {
      const errors = Object.values(error.response.data.errors).flat()
      alert('Validation errors:\n' + errors.join('\n'))
    } else {
      alert(error.response?.data?.message || 'Failed to create task')
    }
  } finally {
    isCreating.value = false
  }
}

// Update task status
const updateTaskStatus = async (task) => {
  isUpdating.value = task.id
  try {
    await axios.put(`/api/tasks/${task.id}`, {
      status: task.status
    })
    
    alert('Task status updated successfully!')
  } catch (error) {
    console.error('Error updating task:', error)
    alert('Failed to update task status')
    // Revert status in UI if failed
    fetchTasks(pagination.value.current_page)
  } finally {
    isUpdating.value = null
  }
}

// Delete task
const deleteTask = async (taskId) => {
  if (!confirm('Are you sure you want to delete this task?')) {
    return
  }
  
  isDeleting.value = taskId
  try {
    await axios.delete(`/api/tasks/${taskId}`)
    
    // If last item on page is deleted, go to previous page
    if (tasks.value.length === 1 && pagination.value.current_page > 1) {
      fetchTasks(pagination.value.current_page - 1)
    } else {
      fetchTasks(pagination.value.current_page)
    }
    
    alert('Task deleted successfully!')
  } catch (error) {
    console.error('Error deleting task:', error)
    alert('Failed to delete task')
  } finally {
    isDeleting.value = null
  }
}

// Initialize
onMounted(() => {
  fetchTasks()
})
</script>

<style scoped>
.container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 20px;
}

.card {
  margin-bottom: 20px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  border: 1px solid #dee2e6;
}

.card-header {
  background-color: #f8f9fa;
  font-weight: 600;
  border-bottom: 1px solid #dee2e6;
}

.table {
  font-size: 14px;
}

.table th {
  background-color: #f8f9fa;
  font-weight: 600;
}

.table-hover tbody tr:hover {
  background-color: rgba(0,0,0,.02);
}

.page-item.active .page-link {
  background-color: #0d6efd;
  border-color: #0d6efd;
}

.page-link {
  cursor: pointer;
  user-select: none;
}

.form-select-sm {
  min-width: 140px;
}

.btn-sm {
  min-width: 80px;
}

.spinner-border-sm {
  margin-right: 5px;
}

.float-end {
  float: right;
}
</style>