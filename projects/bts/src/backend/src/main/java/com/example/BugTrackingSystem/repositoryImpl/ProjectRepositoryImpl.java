package com.example.BugTrackingSystem.repositoryImpl;

import com.example.BugTrackingSystem.model.Project;
import com.example.BugTrackingSystem.repository.ProjectRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.dao.IncorrectResultSizeDataAccessException;
import org.springframework.jdbc.core.BeanPropertyRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public class ProjectRepositoryImpl implements ProjectRepository {

    @Autowired
    private JdbcTemplate jdbcTemplate;

    @Override
    public int saveProject(Project project){
        return jdbcTemplate.update("INSERT INTO project(project_id,project_name,description,start_date,manager_user_id) VALUES(?,?,?,?,?)",
                new Object[] {project.getProjectId(),project.getProjectName(),project.getDescription(),project.getStartDate(),project.getManager().getUserId()});
    }

    @Override
    public List<Project> findAllProjects() {
        return jdbcTemplate.query("SELECT * FROM project", BeanPropertyRowMapper.newInstance(Project.class));
    }

    @Override
    public Project findProjectById(Long projectId) {
        try {
            Project project = jdbcTemplate.queryForObject("SELECT * FROM project WHERE project_id = ?", BeanPropertyRowMapper.newInstance(Project.class), projectId);
            return project;
        }
        catch(IncorrectResultSizeDataAccessException e)
        {
            return null;
        }
    }

    @Override
    public int updateProject(Project project) {
        return jdbcTemplate.update("UPDATE project SET project_name=?,description=?,manager_user_id=? WHERE project_id=?",
                new Object[]{project.getProjectName(),project.getDescription(),project.getManager().getUserId(),project.getProjectId()});
    }

    @Override
    public int deleteProjectById(Long project_id) {
        return jdbcTemplate.update("DELETE FROM project WHERE project_id=?",project_id);
    }

    @Override
    public int deleteAllProjects() {
         return jdbcTemplate.update("DELETE FROM project");
    }

}
