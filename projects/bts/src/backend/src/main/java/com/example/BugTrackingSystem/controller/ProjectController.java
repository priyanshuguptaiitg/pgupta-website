package com.example.BugTrackingSystem.controller;
import com.example.BugTrackingSystem.model.Project;
import com.example.BugTrackingSystem.model.User;
import com.example.BugTrackingSystem.repository.ProjectRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.lang.NonNull;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.*;

import javax.validation.Valid;
import java.util.ArrayList;
import java.util.List;

@RequestMapping("/project")
@RestController
@Controller
public class ProjectController {
    @Autowired
    ProjectRepository projectRepository;

    @PostMapping("/createProject")
    public ResponseEntity<String> createProject(@Valid @NonNull @RequestBody Project project)
    {
        try{
            projectRepository.saveProject(new Project(project.getProjectId(),project.getProjectName(),project.getDescription(),project.getStartDate(),project.getManager()));
            return new ResponseEntity<>("Project was created successfully", HttpStatus.CREATED);
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/AllProjects")
    public ResponseEntity<List<Project>> getAllProjects()
    {
        try{
            List<Project> projects = new ArrayList<Project>();

            projectRepository.findAllProjects().forEach(projects::add);

            if(projects.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(projects,HttpStatus.OK);
        }
        catch(Exception e){
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/{project_id}")
    public ResponseEntity<Project> getProjectById(@PathVariable("project_id") Long projectId)
    {
        try {
            Project project = projectRepository.findProjectById(projectId);
            if(project!=null) return new ResponseEntity<>(project,HttpStatus.OK);
            else{
                System.out.println("Cannot find project");
                return new ResponseEntity<>(HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @PutMapping("/update/{project_id}")
    public ResponseEntity<String> editProjectDetails(@PathVariable("project_id") Long projectId, @RequestBody Project project)
    {
        try{
            Project _project = projectRepository.findProjectById(projectId);

            if(_project!=null)
            {
                String projectName = project.getProjectName();
                String description = project.getDescription();
                User manager= project.getManager();

                if(projectName!=null) _project.setProjectName(projectName);
                if(description!=null) _project.setDescription(description);
                if(manager!=null)  _project.setManager(manager);

                projectRepository.updateProject(_project);
                return new ResponseEntity<>("Project details updated successfully",HttpStatus.OK);
            }
            else
            {
                return new ResponseEntity<>("Cannot find project",HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/{project_id}")
    public ResponseEntity<String> deleteProject(@PathVariable("project_id") Long projectId)
    {
        try{
            Project project = projectRepository.findProjectById(projectId);
            if(project!=null) {
                projectRepository.deleteProjectById(projectId);
                return new ResponseEntity<>("Project deleted successfully",HttpStatus.OK);
            }
            else return new ResponseEntity<>("Cannot find project",HttpStatus.NOT_FOUND);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/AllProjects")
    public ResponseEntity<String> deleteAll()
    {
        try{
            projectRepository.deleteAllProjects();
            return new ResponseEntity<>("All Projects deleted successfully",HttpStatus.OK);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
