package com.example.BugTrackingSystem.controller;

import com.example.BugTrackingSystem.model.Bug;
import com.example.BugTrackingSystem.model.State;
import com.example.BugTrackingSystem.repository.BugRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.lang.NonNull;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.*;

import javax.validation.Valid;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;

@RequestMapping("/bug")
@RestController
@Controller
public class BugController {

    @Autowired
    BugRepository bugRepository;

    @PostMapping("/raiseBug")
    public ResponseEntity<String> raiseBug(@Valid @NonNull @RequestBody Bug bug)
    {
        try{
            bugRepository.saveBug(new Bug(bug.getTitle(),bug.getProject(),bug.getUser(),bug.getPriority(),bug.getDeadline(),bug.getState()));
            return new ResponseEntity<>("Bug was raised successfully", HttpStatus.CREATED);
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/AllBugs")
    public ResponseEntity<List<Bug>> getAllBugs()
    {
        try{
            List<Bug> bugs = new ArrayList<Bug>();

            bugRepository.findAllBugs().forEach(bugs::add);

            if(bugs.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }

            return new ResponseEntity<>(bugs, HttpStatus.OK);
        }

        catch(Exception e){
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }

    }

    @GetMapping("/{bug_id}")
    public ResponseEntity<Bug> getBugById(@PathVariable("bug_id") Long bug_id)
    {
        Bug bug= bugRepository.findByBugId(bug_id);

        if(bug!=null){
            return new ResponseEntity<>(bug, HttpStatus.OK);
        }
        else {
            return new ResponseEntity<>(HttpStatus.NOT_FOUND);
        }
    }

    @GetMapping("/project/{project_id}")
    public ResponseEntity<List<Bug>> getAllBugByProjectId(@PathVariable("project_id") Long projectId)
    {
        try{
            List<Bug> bugs = new ArrayList<Bug>();

            bugRepository.findAllByProjectId(projectId).forEach(bugs::add);

            if(bugs.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(bugs, HttpStatus.OK);
        }
        catch(Exception e){
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/user/{user_id}")
    public ResponseEntity<List<Bug>> getAllBugByUserId(@PathVariable("user_id") Long userId)
    {
        try{
            List<Bug> bugs = new ArrayList<Bug>();

            bugRepository.findAllByUserId(userId).forEach(bugs::add);

            if(bugs.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(bugs, HttpStatus.OK);
        }
        catch(Exception e){
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @PutMapping("/update/{bug_id}")
    public ResponseEntity<String> updateBugDetails(@PathVariable("bug_id") Long bugId, @RequestBody Bug bug)
    {
        try{
            Bug _bug = bugRepository.findByBugId(bugId);
            if(_bug!=null)
            {
                String title = bug.getTitle();
                Integer priority = bug.getPriority();
                Date deadline = bug.getDeadline();
                State state = bug.getState();

                if(title!=null) _bug.setTitle(title);
                if(priority!=null) _bug.setPriority(priority);
                if(deadline!=null) _bug.setDeadline(deadline);
                if(state!=null) _bug.setState(state);

                bugRepository.updateBug(_bug);
                return new ResponseEntity<>("Bug details updated successfully",HttpStatus.OK);
            }
            else
            {
                return new ResponseEntity<>("Cannot find bug",HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/{bug_id}")
    public ResponseEntity<String> deleteBug(@PathVariable("bug_id") Long bugId)
    {
        try {
            Bug bug = bugRepository.findByBugId(bugId);
            if (bug != null) {
                bugRepository.deleteBugById(bugId);
                return new ResponseEntity<>("Bug deleted successfully",HttpStatus.OK);
            }
            else {
                return new ResponseEntity<>("Cannot find bug",HttpStatus.NOT_FOUND);
            }
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/AllBugs")
    public ResponseEntity<String> deleteAllBugs()
    {
        try{
            bugRepository.deleteAll();
            return new ResponseEntity<>("All bugs deleted successfully",HttpStatus.OK);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
